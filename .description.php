<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

$arComponentDescription = [
    "NAME" => GetMessage("Тестовый компонент"),
    "DESCRIPTION" => GetMessage("Описание тестового компонента"),
    "CACHE_PATH" => "Y",
    "SORT" => 50,
    "PATH" => [
        "ID" => "test_list",
        "NAME" => GetMessage("Тестовый компонент"),
    ],
    "COMPLEX" => "N",
];