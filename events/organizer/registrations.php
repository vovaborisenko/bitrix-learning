<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Все заявки');

$APPLICATION->IncludeComponent(
	"academy:registration.list",
	".default",
	[
		"COMPONENT_TEMPLATE" => ".default",
		"MODE" => "all"
	],
	false
);
?>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
?>