<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$arComponentParameters = [
    'GROUPS' => [
        'CACHE_SETTINGS' => [
            'NAME' => 'Настройки кеширования',
        ],
        'LIST_SETTINGS' => [
            'NAME' => 'Настройки списка',
        ],
    ],
    'PARAMETERS' => [
        'IBLOCK_TYPE' => [
            'PARENT' => 'BASE',
            'NAME' => 'Тип инфоблока',
            'TYPE' => 'LIST',
            'VALUES' => [],
            'REFRESH' => 'Y',
            'DEFAULT' => '',
        ],
        'IBLOCK_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'Инфоблок',
            'TYPE' => 'LIST',
            'VALUES' => [],
            'REFRESH' => 'Y',
            'ADDITIONAL_VALUES' => 'Y',
            'DEFAULT' => '',
        ],
        'FIELDS' => [
            'PARENT' => 'LIST_SETTINGS',
            'NAME' => 'Поля для вывода (через запятую)',
            'TYPE' => 'STRING',
            'DEFAULT' => 'NAME,PREVIEW_TEXT,DATE_CREATE',
        ],
        'PROPERTIES' => [
            'PARENT' => 'LIST_SETTINGS',
            'NAME' => 'Свойства для вывода (через запятую)',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'ELEMENTS_COUNT' => [
            'PARENT' => 'LIST_SETTINGS',
            'NAME' => 'Количество элементов на странице',
            'TYPE' => 'STRING',
            'DEFAULT' => '20',
        ],
        'SORT_BY' => [
            'PARENT' => 'LIST_SETTINGS',
            'NAME' => 'Поле для сортировки',
            'TYPE' => 'LIST',
            'VALUES' => [
                'ID' => 'ID',
                'NAME' => 'Название',
                'ACTIVE_FROM' => 'Дата активности',
                'SORT' => 'Сортировка',
                'DATE_CREATE' => 'Дата создания',
            ],
            'DEFAULT' => 'DATE_CREATE',
        ],
        'SORT_ORDER' => [
            'PARENT' => 'LIST_SETTINGS',
            'NAME' => 'Направление сортировки',
            'TYPE' => 'LIST',
            'VALUES' => [
                'ASC' => 'По возрастанию',
                'DESC' => 'По убыванию',
            ],
            'DEFAULT' => 'DESC',
        ],
        'CACHE_TIME' => [
            'PARENT' => 'CACHE_SETTINGS',
            'NAME' => 'Время кеширования (сек.)',
            'TYPE' => 'STRING',
            'DEFAULT' => '3600',
        ],
    ],
];

// Загружаем данные динамически
CModule::IncludeModule('iblock');

// Типы инфоблоков
$arIBlockType = CIBlockParameters::GetIBlockTypes();
$arComponentParameters['PARAMETERS']['IBLOCK_TYPE']['VALUES'] = $arIBlockType;

// Если выбран тип инфоблока, загружаем инфоблоки этого типа
if (!empty($arCurrentValues['IBLOCK_TYPE'])) {
    $arIBlock = [];
    $rsIBlock = CIBlock::GetList(
        ['SORT' => 'ASC'],
        ['TYPE' => $arCurrentValues['IBLOCK_TYPE'], 'ACTIVE' => 'Y']
    );
    while ($arr = $rsIBlock->Fetch()) {
        $arIBlock[$arr['ID']] = '[' . $arr['ID'] . '] ' . $arr['NAME'];
    }
    $arComponentParameters['PARAMETERS']['IBLOCK_ID']['VALUES'] = $arIBlock;
} else {
    // Если тип не выбран, показываем все инфоблоки
    $arIBlock = [];
    $rsIBlock = CIBlock::GetList(['SORT' => 'ASC'], ['ACTIVE' => 'Y']);
    while ($arr = $rsIBlock->Fetch()) {
        $arIBlock[$arr['ID']] = '[' . $arr['ID'] . '] ' . $arr['NAME'];
    }
    $arComponentParameters['PARAMETERS']['IBLOCK_ID']['VALUES'] = $arIBlock;
}