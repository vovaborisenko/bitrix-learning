<?php

use Academy\Events\Access;
use Academy\Events\RegistrationTable;
use Bitrix\Main\Context;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\Text\HtmlFilter;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
$APPLICATION->SetTitle('Заявки');

Loader::requireModule('academy.events');
$isOrganizer = Access::isOrganizer(CurrentUser::get());

if ($isOrganizer) {
    $request = Context::getCurrent()->getRequest();

    if ($request->isPost() && check_bitrix_sessid() && $request->getPost('cancel_id')) {
        $id = (int)$request->getPost('cancel_id');
        $registration = RegistrationTable::getByPrimary($id, ['select' => ['ID']])->fetch();

        if ($registration) {
            RegistrationTable::update($id, ['STATUS' => RegistrationTable::STATUS_CANCELLED]);
        }
    }

    $allowedSort = ['ID', 'NAME', 'STATUS'];
    $sort = (string)$request->getQuery('sort');
    if (!in_array($sort, $allowedSort, true)) {
        $sort = 'ID';
    }

    $rows = RegistrationTable::getList([
        'select' => ['ID', 'NAME', 'STATUS', 'UF_MANAGER_NOTE'],
        'order' => [$sort => 'DESC'],
    ])->fetchAll();
}
if ($isOrganizer): ?>
    <table>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= HtmlFilter::encode($row['NAME']) ?></td>
                <td><?= HtmlFilter::encode($row['STATUS']) ?></td>
                <td><?= HtmlFilter::encode($row['UF_MANAGER_NOTE']) ?></td>
                <td>
                    <form method="post">
                        <?= bitrix_sessid_post() ?>
                        <input type="hidden" name="cancel_id" value="<?= HtmlFilter::encode($row['ID']) ?>">
                        <button type="submit">Отменить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php
endif;
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
?>