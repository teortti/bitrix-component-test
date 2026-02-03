<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\Main\UI\Filter\Options as FilterOptions;
use Bitrix\Iblock\ElementTable;

class TestListComponent extends CBitrixComponent
{       
    public function executeComponent()
    {
        if (!Loader::includeModule('iblock')) {
            $this->arResult['ERROR'] = 'Модуль инфоблоков не установлен';
            $this->includeComponentTemplate();
            return;
        }
        
        $iblockId = (int)$this->arParams['IBLOCK_ID'];
        
        if ($iblockId <= 0) {
            $this->arResult['ERROR'] = 'Инфоблок не выбран';
            $this->includeComponentTemplate();
            return;
        }
        
        if ($this->startResultCache($this->arParams['CACHE_TIME'], $this->getCacheId())) {
            $this->getElements($iblockId);
            $this->endResultCache();
        }
        
        $this->includeComponentTemplate();
    }
    
    public function getCacheId($additionalCacheID = false)
    {
        $cacheId = [
            $this->arParams['IBLOCK_ID'],
            $this->arParams['FIELDS'],
            $this->arParams['PROPERTIES'],
            Application::getInstance()->getContext()->getRequest()->getQueryList(),
        ];
        
        if ($additionalCacheID !== false) {
            if (is_array($additionalCacheID)) {
                $cacheId = array_merge($cacheId, $additionalCacheID);
            } else {
                $cacheId[] = $additionalCacheID;
            }
        }
        
        return $cacheId;
    }
    
    private function getElements($iblockId)
    {
        $request = Application::getInstance()->getContext()->getRequest();

        $gridId = 'IBLOCK_LIST_GRID_' . $iblockId;
        $gridOptions = new GridOptions($gridId);
        $sort = $gridOptions->GetSorting(['sort' => ['ID' => 'DESC']]);
        $navParams = $gridOptions->GetNavParams();
        $pageSize = (int)($navParams['nPageSize'] ?? $this->arParams['ELEMENTS_COUNT']);

        $nav = new PageNavigation('nav_' . $iblockId);
        $nav->setPageSize($pageSize)->allowAllRecords(false)->initFromUri();

        if ($page = (int)$request->get('page')) {
            $nav->setCurrentPage($page);
        }

        $filterId = 'IBLOCK_LIST_FILTER_' . $iblockId;
        $filterOptions = new FilterOptions($filterId);
        $filterData = $filterOptions->getFilter([]);
        
        $ormFilter = ['=IBLOCK_ID' => $iblockId, '=ACTIVE' => 'Y'];

        if (!empty($filterData['FIND'])) {
            $search = trim($filterData['FIND']);
            $ormFilter[] = [
                'LOGIC' => 'OR',
                ['%NAME' => $search],
                ['%PREVIEW_TEXT' => $search],
                ['%DETAIL_TEXT' => $search]
            ];
        }

        if (!empty($filterData['DATE_CREATE_from'])) {
            try {
                $ormFilter['>=DATE_CREATE'] = DateTime::createFromUserTime($filterData['DATE_CREATE_from']);
            } catch (\Exception $e) {
                echo $e;
            }
        }
        
        if (!empty($filterData['DATE_CREATE_to'])) {
            try {
                $dateTo = DateTime::createFromUserTime($filterData['DATE_CREATE_to']);
                $ormFilter['<=DATE_CREATE'] = $dateTo;
            } catch (\Exception $e) {
                echo $e;
            }
        }

        $fields = $this->getFieldsForSelect();

        $totalCount = ElementTable::getCount($ormFilter);
        $nav->setRecordCount($totalCount);

        $elements = [];
        if ($totalCount > 0) {
            $query = ElementTable::query()
                ->setSelect($fields)
                ->setFilter($ormFilter)
                ->setOrder($sort['sort'])
                ->setLimit($nav->getLimit())
                ->setOffset($nav->getOffset());
            
            $result = $query->exec();
            
            while ($element = $result->fetch()) {
                if (isset($element['DATE_CREATE'])) {
                    $element['DATE_CREATE'] = $element['DATE_CREATE']->toString();
                }
                $elements[] = ['id' => $element['ID'], 'data' => $element];
            }
        }

        if (!empty($elements)) {
            $this->addProperties($iblockId, $elements);
        }

        $gridColumns = $this->prepareGridColumns($fields);

        $this->arResult = [
            'ITEMS' => $elements,
            'TOTAL_COUNT' => $totalCount,
            'NAV_OBJECT' => $nav,
            'GRID_ID' => $gridId,
            'FILTER_ID' => $filterId,
            'GRID_COLUMNS' => $gridColumns,
        ];
    }
    
    private function getFieldsForSelect()
    {
        $fields = array_filter(array_map('trim', explode(',', $this->arParams['FIELDS'])));
        if (!in_array('ID', $fields)) array_unshift($fields, 'ID');

        if (strpos($this->arParams['FIELDS'], 'DATE_CREATE') !== false && !in_array('DATE_CREATE', $fields)) {
            $fields[] = 'DATE_CREATE';
        }
        
        return $fields;
    }
    
    private function addProperties($iblockId, &$elements)
    {
        $properties = array_filter(array_map('trim', explode(',', $this->arParams['PROPERTIES'])));
        if (empty($properties)) return;
        
        foreach ($elements as &$element) {
            $elementId = $element['id'];
            
            foreach ($properties as $propertyCode) {
                $value = $this->getPropertyValue($iblockId, $elementId, $propertyCode);
                $element['data']['PROPERTY_' . $propertyCode] = $value;
            }
        }
    }
    
    private function getPropertyValue($iblockId, $elementId, $propertyCode)
    {
        $res = \CIBlockElement::GetProperty(
            $iblockId,
            $elementId,
            [],
            ['CODE' => $propertyCode]
        );
        
        $values = [];
        while ($prop = $res->Fetch()) {
            $value = $this->formatValue($prop);
            if ($prop['MULTIPLE'] == 'Y') {
                $values[] = $value;
            } else {
                return $value;
            }
        }
        
        return !empty($values) ? implode(', ', $values) : '';
    }
    
    private function formatValue($prop)
    {
        $value = $prop['VALUE'];
        if (empty($value) && $value !== '0' && $value !== 0) return '';
        
        switch ($prop['PROPERTY_TYPE']) {
            case 'L': 
                return $prop['VALUE_ENUM'] ?: $value;
            case 'F':
                if ($file = \CFile::GetFileArray($value)) {
                    if (strpos($file['CONTENT_TYPE'], 'image/') === 0) {
                        $resized = \CFile::ResizeImageGet(
                            $value,
                            ['width' => 50, 'height' => 50],
                            BX_RESIZE_IMAGE_PROPORTIONAL,
                            true
                        );
                        return '<img src="' . $resized['src'] . '" alt="' . $file['ORIGINAL_NAME'] . '" style="max-width:50px;">';
                    } else {
                        return '<a href="' . $file['SRC'] . '">' . $file['ORIGINAL_NAME'] . '</a>';
                    }
                }
                return '';
                
            case 'E':
                if ($el = \CIBlockElement::GetByID($value)->Fetch()) {
                    return $el['NAME'] . ' [ID:' . $value . ']';
                }
                return '';
                
            case 'N':
                return number_format($value, 0, '.', ' ');
                
            default:
                return htmlspecialchars($value);
        }
    }
    
    private function prepareGridColumns($fields)
    {
        $columns = [];
        $fieldTitles = [
            'ID' => 'ID', 'NAME' => 'Название', 'DATE_CREATE' => 'Дата создания',
            'PREVIEW_TEXT' => 'Описание', 'DETAIL_TEXT' => 'Детальное описание',
            'DATE_ACTIVE_FROM' => 'Дата активности', 'SORT' => 'Сортировка',
        ];

        foreach ($fields as $field) {
            $column = [
                'id' => $field,
                'name' => $fieldTitles[$field] ?? $field,
                'default' => true,
                'editable' => false,
            ];

            if ($field === 'DATE_CREATE') {
                $column['type'] = 'date';
            }
            
            $columns[] = $column;
        }

        $properties = array_filter(array_map('trim', explode(',', $this->arParams['PROPERTIES'])));
        foreach ($properties as $property) {
            $columns[] = [
                'id' => 'PROPERTY_' . $property,
                'name' => $property,
                'default' => true,
                'editable' => false,
                'sort' => false
            ];
        }
        
        return $columns;
    }
}