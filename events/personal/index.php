<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Мои заявки');

$APPLICATION->IncludeComponent(
	"academy:registration.list", 
	".default", 
	[
		"COMPONENT_TEMPLATE" => ".default",
		"MODE" => "my"
	],
	false
);
?>
<?php
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
?>