<?php
/**
 * "WhatsApp" button of a document: opens a small dialog (customer or salesman, number) and then WhatsApp
 * with the document's number, total and a link to view / download it.
 * @var string $waType quotation | invoice | delivery | cash
 * @var int $waId
 * @var string $waClass extra classes (optional)
 */
$waOrg = \App\Core\Auth::organization();
$waData = $waOrg ? \App\Controllers\ShareController::buttonData($waType, (int) $waId, (int) $waOrg['id']) : [];
?>
<button type="button" class="btn btn-wa-send <?= e($waClass ?? '') ?>" data-wa-send data-type="<?= e($waType) ?>" data-id="<?= (int) $waId ?>"
        data-customer="<?= e((string) ($waData['customer'] ?? '')) ?>" data-customer-phone="<?= e((string) ($waData['customerPhone'] ?? '')) ?>" data-has-customer="<?= !empty($waData['hasCustomer']) ? '1' : '0' ?>"
        data-salesman="<?= e((string) ($waData['salesman'] ?? '')) ?>" data-salesman-phone="<?= e((string) ($waData['salesmanPhone'] ?? '')) ?>" data-has-salesman="<?= !empty($waData['hasSalesman']) ? '1' : '0' ?>" data-salesmen="<?= e(json_encode($waData['salesmen'] ?? [])) ?>"
        title="Send to the salesman on WhatsApp" aria-label="Send to the salesman on WhatsApp">
    <svg viewBox="0 0 32 32" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.7c-2 0-3.9-.5-5.6-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.7 10.7 0 1 1 16 26.7zm5.9-8c-.3-.2-1.9-.9-2.2-1-.3-.1-.5-.2-.7.2l-1 1.2c-.2.2-.4.2-.7.1a8.8 8.8 0 0 1-4.4-3.8c-.3-.6.3-.5.9-1.7.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.7 5 2.1.9 2.9 1 4 .8.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5l-.3-.3z"/></svg>
    <span>WhatsApp</span>
</button>
