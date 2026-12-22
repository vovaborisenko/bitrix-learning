<?php

use Academy\Events\Access;
use Academy\Events\RegistrationTable;
use Bitrix\Main\Application;
use Bitrix\Main\Context;
use Bitrix\Main\DB\SqlExpression;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Loader;
use Bitrix\Main\Text\HtmlFilter;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';

global $APPLICATION;
$APPLICATION->SetTitle('Отчет заявок');

Loader::requireModule('academy.events');

$request = Context::getCurrent()->getRequest();
$status = (string)$request->getQuery('status');
$allowed = [
    RegistrationTable::STATUS_NEW,
    RegistrationTable::STATUS_CONFIRMED,
    RegistrationTable::STATUS_CANCELLED,
];
if (!in_array(mb_strtoupper($status), $allowed, true)) {
    $status = RegistrationTable::STATUS_CONFIRMED;
}

$sql = new SqlExpression(
    'SELECT EVENT_ID, COUNT(*) AS CNT, SUM(SEATS) AS SEATS_TOTAL FROM ?#'
        . ' WHERE STATUS = ?s GROUP BY EVENT_ID ORDER BY EVENT_ID',
    RegistrationTable::getTableName(),
    $status
);
$connection = Application::getConnection();
$tracker = $connection->startTracker(true);
$result = $connection->query($sql);
?>
<?php if (Access::isOrganizer(CurrentUser::get())): ?>
    <p>Выбранный статус <?= HtmlFilter::encode($status) ?></p>
    <div class="events-table-wrap">
        <table>
            <tr>
                <th>Мероприятие</th>
                <th>Заявок</th>
                <th>Мест</th>
            </tr>
            <?php while ($row = $result->fetch()): ?>
                <tr>
                    <td><?= (int)$row['EVENT_ID'] ?></td>
                    <td><?= (int)$row['CNT'] ?></td>
                    <td><?= (int)$row['SEATS_TOTAL'] ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
    <ul>
        <?php foreach ($tracker->getQueries() as $query): ?>
            <li><?= HtmlFilter::encode($query->getSql()) . ' — ' . round($query->getTime(), 4) . ' с' ?></li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p>Отчет доступен только администратору</p>
<?php
endif;
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
