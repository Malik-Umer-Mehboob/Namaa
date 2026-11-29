<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\ContractHtml;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Contract;
use App\Models\ContractContent;
use App\Models\ContractLedger;
use App\Models\Customer;
use App\Models\Salesman;

/** Contract → Add content (saved contract texts) and Contract paper. */
final class ContractController
{
    private const MAX_CONTENT = 60000;

    /** Add content: the paste box, plus the contents already saved. */
    public function content(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = mb_substr($request->string('q'), 0, 100);
        $editing = (int) $request->string('edit') > 0 ? ContractContent::find((int) $org['id'], (int) $request->string('edit')) : null;

        View::render('contracts/content', [
            'title' => 'Contract content',
            'user' => $user,
            'organization' => $org,
            'contents' => ContractContent::all((int) $org['id'], $search),
            'search' => $search,
            'editing' => $editing,
            'breadcrumbs' => [
                ['label' => 'Contract', 'href' => url('/contracts/content')],
                ['label' => $editing ? 'Edit content' : 'Add content'],
            ],
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        [$title, $content] = $this->validated($request, '/contracts/content');
        $id = ContractContent::create((int) $org['id'], (int) $user['id'], $title, $content);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'contract_content.created', ['id' => $id], $request->ip);
        Session::toast('success', 'Contract content “' . $title . '” saved.');
        Session::put('content_saved', $title);   // shown as a centred "saved" box on the next page
        redirect('/contracts/content');
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        if (!ContractContent::find((int) $org['id'], $id)) {
            Session::toast('error', 'Contract content not found.');
            redirect('/contracts/content');
        }
        [$title, $content] = $this->validated($request, '/contracts/content?edit=' . $id);
        ContractContent::update((int) $org['id'], $id, $title, $content);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'contract_content.updated', ['id' => $id], $request->ip);
        Session::toast('success', 'Contract content “' . $title . '” updated.');
        Session::put('content_saved', $title);   // shown as a centred "saved" box on the next page
        redirect('/contracts/content');
    }

    public function delete(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        if (ContractContent::delete((int) $org['id'], $id)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'contract_content.deleted', ['id' => $id], $request->ip);
            Session::toast('success', 'Contract content deleted.');
        } else {
            Session::toast('error', 'Contract content not found.');
        }
        redirect('/contracts/content');
    }

    /** Contract paper: list of contracts, one open in the side panel (?open=ID). */
    public function papers(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = mb_substr($request->string('q'), 0, 100);
        $page = max(1, (int) $request->string('page', '1'));
        $result = Contract::paginate((int) $org['id'], $search, $page);
        View::render('contracts/papers', [
            'title' => 'Create new contract',
            'user' => $user,
            'organization' => $org,
            'contracts' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / Contract::PER_PAGE)),
            'search' => $search,
            'open' => (int) $request->string('open') > 0 ? Contract::find((int) $org['id'], (int) $request->string('open')) : null,
            'contentCount' => count(ContractContent::all((int) $org['id'])),
            'breadcrumbs' => [
                ['label' => 'Contract', 'href' => url('/contracts/papers')],
                ['label' => 'Create new contract'],
            ],
        ]);
    }

    public function create(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $today = date('Y-m-d');
        $this->renderForm($user, $org, [
            'contract' => [
                'template' => '1',
                'show_english' => '0',
                // First party mobile: the signed-in user's mobile to start with; it can be changed.
                'first_party_mobile' => (string) ($user['mobile_number'] ?? ''),
                'start_date' => $today,
                'duration_years' => '1',
                'end_date' => date('Y-m-d', strtotime($today . ' +1 year -1 day')),
                'content_id' => (string) $request->string('content_id'),
            ],
            'isEdit' => false,
        ]);
    }

    /**
     * Renew: a new contract filled from the old one, starting the day after it ends, for one year.
     * The old contract stays in the history and stops counting as expiring/expired once the renewal is saved.
     */
    public function renew(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $old = $this->found((int) $org['id'], (int) $request->string('id'));
        if (!empty($old['renewed_by_id'])) {
            Session::toast('info', 'This contract was already renewed.');
            redirect('/contracts/papers?open=' . (int) $old['renewed_by_id']);
        }
        $start = date('Y-m-d', strtotime($old['end_date'] . ' +1 day'));
        $years = min(6, max(1, (int) ($old['duration_years'] ?? 1)));
        $this->renderForm($user, $org, [
            'contract' => [
                'content_id' => (string) ($old['content_id'] ?? ''),
                'contract_type' => (string) ($old['contract_type'] ?? ''),
                'template' => (string) ($old['template'] ?? '1'),
                'second_party_cr' => (string) ($old['second_party_cr'] ?? ''),
                'first_party_mobile' => (string) ($old['first_party_mobile'] ?? ''),
                'show_english' => (string) ($old['show_english'] ?? '1'),
                'customer_id' => (string) ($old['customer_id'] ?? ''),
                'customer_name' => $old['customer_name'],
                'region' => $old['region'], 'city' => $old['city'], 'district' => $old['district'], 'street' => $old['street'],
                'contact_phone' => $old['contact_phone'] ?? '',
                'salesman_id' => (string) ($old['salesman_id'] ?? ''),
                'start_date' => $start,
                'duration_years' => (string) $years,
                'end_date' => date('Y-m-d', strtotime($start . ' +' . $years . ' year -1 day')),
                'renewal_of' => (int) $old['id'],
                'renewal_of_number' => $old['contract_number'],
            ],
            'isEdit' => false,
        ]);
    }

    public function edit(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $contract = $this->found((int) $org['id'], (int) $request->string('id'));
        $this->renderForm($user, $org, ['contract' => $contract, 'isEdit' => true]);
    }

    public function storeContract(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $renewalOf = (int) $request->string('renewal_of');
        $old = $renewalOf > 0 ? Contract::find((int) $org['id'], $renewalOf) : null;
        $data = $this->validatedContract($request, (int) $org['id'], $old ? '/contracts/renew?id=' . $renewalOf : '/contracts/create');
        $data += ContractLedger::lockFor(Salesman::find((int) $org['id'], (int) $data['salesman_id']), ContractLedger::years($data));
        $id = Contract::create((int) $org['id'], (int) $user['id'], $data);
        Contract::setNumber((int) $org['id'], $id, $data['custom_number'] ?? null);
        if ($old && empty($old['renewed_by_id'])) {
            Contract::markRenewed((int) $org['id'], (int) $old['id'], $id);
        }
        $saved = Contract::find((int) $org['id'], $id);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'contract.created', ['id' => $id], $request->ip);
        Session::toast('success', 'Contract ' . ($saved['contract_number'] ?? '') . ' saved.' . ($old ? ' It renews ' . $old['contract_number'] . '.' : ''));
        redirect('/contracts/papers?open=' . $id);
    }

    public function updateContract(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $existing = $this->found((int) $org['id'], $id);
        $data = $this->validatedContract($request, (int) $org['id'], '/contracts/edit?id=' . $id);
        // Ledger amount: a paid contract keeps its amount; the same salesman keeps his locked price; another salesman gets his price.
        if (($existing['payment_status'] ?? 'pending') === 'paid') {
            $data['salesman_price'] = $existing['salesman_price'];
            $data['amount'] = $existing['amount'];
        } elseif ((int) $existing['salesman_id'] === (int) $data['salesman_id'] && $existing['salesman_price'] !== null) {
            $data['salesman_price'] = (float) $existing['salesman_price'];
            $data['amount'] = round((float) $existing['salesman_price'] * ContractLedger::years($data), 2);
        } else {
            $data += ContractLedger::lockFor(Salesman::find((int) $org['id'], (int) $data['salesman_id']), ContractLedger::years($data));
        }
        Contract::update((int) $org['id'], $id, $data);
        Contract::setNumber((int) $org['id'], $id, $data['custom_number'] ?? null);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'contract.updated', ['id' => $id], $request->ip);
        Session::toast('success', 'Contract ' . ($data['custom_number'] ?? $existing['contract_number']) . ' updated.');
        redirect('/contracts/papers?open=' . $id);
    }

    public function deleteContract(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        if (Contract::delete((int) $org['id'], $id)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'contract.deleted', ['id' => $id], $request->ip);
            Session::toast('success', 'Contract deleted.');
        } else {
            Session::toast('error', 'Contract not found.');
        }
        redirect($request->string('back') === 'report' ? '/contracts/report' : '/contracts/papers');
    }

    /** Printable contract (A4). ?embed=1 inside the side panel, ?print=1 opens the print dialog. */
    public function show(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $contract = $this->found((int) $org['id'], (int) $request->string('id'));
        View::render('contracts/print', [
            'title' => $contract['contract_number'],
            'organization' => $org,
            'contract' => $contract,
            'embed' => $request->string('embed') === '1',
            'autoPrint' => $request->string('print') === '1',
            'pdfMode' => $request->string('pdf') === '1',
        ], null);
    }

    /** Contract report: ending soon, expired, and how many contracts each company has. */
    public function report(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $filter = $request->string('show', 'all');
        $filter = in_array($filter, ['all', 'active', 'expiring', 'expired', 'renewed'], true) ? $filter : 'all';
        $search = mb_substr($request->string('q'), 0, 100);
        $customer = mb_substr($request->string('customer'), 0, 191);
        $page = max(1, (int) $request->string('page', '1'));
        $list = Contract::reportList((int) $org['id'], $filter, $search, $customer, $page);
        View::render('contracts/report', [
            'title' => 'Contract report',
            'user' => $user,
            'organization' => $org,
            'totals' => Contract::reportTotals((int) $org['id']),
            'byCustomer' => Contract::byCustomer((int) $org['id']),
            'rows' => $list['rows'],
            'total' => $list['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($list['total'] / 15)),
            'filter' => $filter,
            'search' => $search,
            'customer' => $customer,
            'breadcrumbs' => [
                ['label' => 'Contract', 'href' => url('/contracts/papers')],
                ['label' => 'Contract report'],
            ],
        ]);
    }

    /** Salesman Price List: every salesman with his one-year contract paper price. */
    public function prices(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = mb_substr($request->string('q'), 0, 100);
        View::render('contracts/prices', [
            'title' => 'Salesman Contract Rates',
            'user' => $user,
            'organization' => $org,
            'salesmen' => ContractLedger::priceList((int) $org['id'], $search),
            'search' => $search,
            'breadcrumbs' => [
                ['label' => 'Contract', 'href' => url('/contracts/papers')],
                ['label' => 'Salesman Contract Rates'],
            ],
        ]);
    }

    public function savePrice(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('salesman_id');
        $raw = str_replace([',', ' '], '', $request->string('price'));
        if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $raw)) {
            Session::toast('error', 'Enter a price such as 100 or 99.50.');
            redirect('/contracts/prices');
        }
        if (!ContractLedger::setPrice((int) $org['id'], $id, (float) $raw, (int) $user['id'])) {
            Session::toast('error', 'Salesman not found.');
            redirect('/contracts/prices');
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], 'salesman.contract_price', ['salesman_id' => $id, 'price' => $raw], $request->ip);
        Session::toast('success', 'Price saved. New contracts of this salesman use SAR ' . number_format((float) $raw, 2) . ' per year.');
        redirect('/contracts/prices');
    }

    /** Contract Paper Ledger: contracts and amounts of one salesman, paid / pending. */
    public function ledger(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $month = $request->string('month', date('Y-m'));
        $month = $month === 'all' || preg_match('/^\d{4}-\d{2}$/', $month) ? $month : date('Y-m');
        $status = $request->string('status', 'all');
        $salesmen = ContractLedger::priceList((int) $org['id'], '', true);   // deleted salesmen keep their ledger
        $salesmanId = (int) $request->string('salesman');
        $selected = null;
        foreach ($salesmen as $s) {
            if ((int) $s['id'] === $salesmanId) {
                $selected = $s;
            }
        }
        $rows = $selected ? ContractLedger::contracts((int) $org['id'], (int) $selected['id'], $month === 'all' ? '' : $month, $status) : [];
        View::render('contracts/ledger', [
            'title' => 'Contract Statement',
            'user' => $user,
            'organization' => $org,
            'salesmen' => $salesmen,
            'selected' => $selected,
            'rows' => $rows,
            'totals' => ContractLedger::totals($rows),
            'summary' => $selected ? [] : ContractLedger::summary((int) $org['id'], $month === 'all' ? '' : $month),
            'month' => $month,
            'status' => $status,
            'breadcrumbs' => [
                ['label' => 'Contract', 'href' => url('/contracts/papers')],
                ['label' => 'Contract Statement'],
            ],
        ]);
    }

    public function payment(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $status = $request->string('status') === 'paid' ? 'paid' : 'pending';
        if (ContractLedger::setPayment((int) $org['id'], $id, $status, $request->string('method'), $request->string('paid_on'))) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'contract.payment', ['id' => $id, 'status' => $status], $request->ip);
            Session::toast('success', $status === 'paid' ? 'Marked as paid.' : 'Marked as pending.');
        } else {
            Session::toast('error', 'Contract not found.');
        }
        $back = $request->string('back');
        redirect(str_starts_with($back, '/contracts/ledger') ? $back : '/contracts/ledger');
    }

    private function renderForm(array $user, array $org, array $data): void
    {
        $contract = $data['contract'];
        View::render('contracts/form', [
            'title' => $data['isEdit'] ? 'Edit contract' : (!empty($contract['renewal_of']) ? 'Renew contract' : 'Create contract'),
            'user' => $user,
            'organization' => $org,
            'contract' => $contract,
            'isEdit' => $data['isEdit'],
            'nextNumber' => $data['isEdit'] ? (string) $contract['contract_number'] : Contract::nextNumberPreview((int) $org['id']),
            'contents' => ContractContent::all((int) $org['id']),
            'customers' => Contract::customerChoices((int) $org['id']),
            'suggest' => Contract::suggestions((int) $org['id']),
            'salesmanOptions' => Salesman::options((int) $org['id'], (int) ($contract['salesman_id'] ?? 0) ?: null),
            'breadcrumbs' => [
                ['label' => 'Contract', 'href' => url('/contracts/papers')],
                ['label' => $data['isEdit'] ? 'Edit contract' : (!empty($contract['renewal_of']) ? 'Renew contract' : 'Create contract')],
            ],
        ]);
    }

    private function found(int $organizationId, int $id): array
    {
        $contract = Contract::find($organizationId, $id);
        if (!$contract) {
            Session::toast('error', 'Contract not found.');
            redirect('/contracts/papers');
        }
        return $contract;
    }

    /** Checks the contract form; on errors goes back with the messages. */
    private function validatedContract(Request $request, int $organizationId, string $back): array
    {
        $in = [
            'content_id' => $request->string('content_id'),
            'template' => $request->string('template', '1'),
            'second_party_cr' => trim($request->string('second_party_cr')),
            'first_party_mobile' => trim($request->string('first_party_mobile')),
            'show_english' => $request->string('show_english') === '1' ? '1' : '0',
            'contract_type' => trim((string) preg_replace('/\s+/u', ' ', $request->string('contract_type'))),
            'customer_id' => $request->string('customer_id'),
            'customer_name' => trim($request->string('customer_name')),
            'region' => $request->string('region'),
            'city' => trim($request->string('city')),
            'district' => trim($request->string('district')),
            'street' => trim($request->string('street')),
            'contact_phone' => trim($request->string('contact_phone')),
            'salesman_id' => $request->string('salesman_id'),
            'start_date' => $request->string('start_date'),
            'duration_years' => $request->string('duration_years'),
            'end_date' => $request->string('end_date'),
            'start_hijri' => trim($request->string('start_hijri')),
            'end_hijri' => trim($request->string('end_hijri')),
        ];
        $errors = [];
        $content = ctype_digit($in['content_id']) ? ContractContent::find($organizationId, (int) $in['content_id']) : null;
        if (!$content) {
            $errors['content_id'] = 'Choose the contract content.';
        }
        if (!in_array($in['template'], ['1', '2'], true)) {
            $errors['template'] = 'Choose template 1 or 2.';
        }
        if ($in['second_party_cr'] !== '' && !preg_match('/^[0-9A-Za-z\-\s]{3,30}$/', $in['second_party_cr'])) {
            $errors['second_party_cr'] = 'Use digits only (3–30 characters).';
        }
        if ($in['first_party_mobile'] !== '' && !preg_match('/^[0-9+()\-\s]{5,30}$/', $in['first_party_mobile'])) {
            $errors['first_party_mobile'] = 'Use digits only (with +, spaces or dashes), 5–30 characters.';
        }
        if (mb_strlen($in['contract_type']) > 150) {
            $errors['contract_type'] = 'Use at most 150 characters.';
        }
        if ($in['customer_name'] === '') {
            $errors['customer_name'] = 'Enter or choose the company name.';
        } elseif (mb_strlen($in['customer_name']) > 191) {
            $errors['customer_name'] = 'Use at most 191 characters.';
        }
        $customerId = null;
        if (ctype_digit($in['customer_id']) && (int) $in['customer_id'] > 0) {
            $customerId = Customer::find($organizationId, (int) $in['customer_id']) ? (int) $in['customer_id'] : null;
        }
        if ($in['region'] !== '' && !isset(Contract::REGIONS[$in['region']])) {
            $errors['region'] = 'Choose a region from the list.';
        }
        foreach (['city' => 150, 'district' => 150, 'street' => 255] as $f => $max) {
            if (mb_strlen($in[$f]) > $max) {
                $errors[$f] = "Use at most $max characters.";
            }
        }
        if ($in['contact_phone'] !== '' && !preg_match('/^[0-9+()\-\s]{5,30}$/', $in['contact_phone'])) {
            $errors['contact_phone'] = 'Use digits only (with +, spaces or dashes), 5–30 characters.';
        }
        $salesmanId = null;
        if ($in['salesman_id'] === '' || $in['salesman_id'] === '0') {
            // The salesman's full name is printed on the contract, so one must be chosen.
            $errors['salesman_id'] = 'Choose the salesman (or create one with “+ Create salesman”).';
        } elseif (ctype_digit($in['salesman_id']) && (int) $in['salesman_id'] > 0) {
            // New contracts need an active salesman; an edited contract may keep its (now inactive) salesman.
            $editing = (int) $request->string('id') > 0 ? Contract::find($organizationId, (int) $request->string('id')) : null;
            $keeps = $editing && (int) ($editing['salesman_id'] ?? 0) === (int) $in['salesman_id'];
            if (Salesman::findActive($organizationId, (int) $in['salesman_id']) || ($keeps && Salesman::find($organizationId, (int) $in['salesman_id']))) {
                $salesmanId = (int) $in['salesman_id'];
            } else {
                $errors['salesman_id'] = 'Choose a salesman from the list.';
            }
        }
        $start = \DateTime::createFromFormat('!Y-m-d', $in['start_date']);
        $end = \DateTime::createFromFormat('!Y-m-d', $in['end_date']);
        if (!$start || $start->format('Y-m-d') !== $in['start_date']) {
            $errors['start_date'] = 'Pick the starting date.';
        }
        if (!$end || $end->format('Y-m-d') !== $in['end_date']) {
            $errors['end_date'] = 'Pick the ending date.';
        } elseif ($start && $end < $start) {
            $errors['end_date'] = 'The ending date must be after the starting date.';
        }
        $years = $in['duration_years'] === '' ? null : (int) $in['duration_years'];
        if ($years !== null && ($years < 1 || $years > 6)) {
            $errors['duration_years'] = 'Choose 1 to 6 years.';
        }
        foreach (['start_hijri', 'end_hijri'] as $f) {
            if (mb_strlen($in[$f]) > 60) {
                $errors[$f] = 'Use at most 60 characters.';
            }
        }
        // Contract number: may be changed with the pencil button; it must stay unique in the company.
        $customNumber = mb_substr(trim($request->string('contract_number')), 0, 30);
        if ($customNumber !== '') {
            if (!preg_match('/^[\p{L}\p{N}\-\/_. ]{1,30}$/u', $customNumber)) {
                $errors['contract_number'] = 'Use letters, digits, - / _ or . (at most 30).';
            } elseif (Contract::numberTaken($organizationId, $customNumber, (int) $request->string('id'))) {
                $errors['contract_number'] = 'Another contract already has this number.';
            }
            $in['contract_number'] = $customNumber;
        }
        if ($errors) {
            Session::flashErrors($errors, $in);
            Session::toast('error', 'Please fill in the highlighted fields.');
            redirect($back);
        }
        return [
            'custom_number' => $customNumber !== '' ? $customNumber : null,
            'content_id' => (int) $content['id'],
            'content_title' => (string) $content['title'],
            'template' => (int) $in['template'],
            'second_party_cr' => $in['second_party_cr'] !== '' ? $in['second_party_cr'] : null,
            'first_party_mobile' => $in['first_party_mobile'] !== '' ? $in['first_party_mobile'] : null,
            'show_english' => (int) $in['show_english'],
            'contract_type' => $in['contract_type'] !== '' ? $in['contract_type'] : null,
            'content_html' => (string) $content['content'],
            'customer_id' => $customerId,
            'customer_name' => $in['customer_name'],
            'region' => $in['region'] !== '' ? $in['region'] : null,
            'city' => $in['city'] !== '' ? $in['city'] : null,
            'district' => $in['district'] !== '' ? $in['district'] : null,
            'street' => $in['street'] !== '' ? $in['street'] : null,
            'contact_phone' => $in['contact_phone'] !== '' ? $in['contact_phone'] : null,
            'salesman_id' => $salesmanId,
            'start_date' => $in['start_date'],
            'end_date' => $in['end_date'],
            'duration_years' => $years,
            'start_hijri' => $in['start_hijri'] !== '' ? $in['start_hijri'] : null,
            'end_hijri' => $in['end_hijri'] !== '' ? $in['end_hijri'] : null,
        ];
    }

    /** @return array{0:string,1:string} */
    private function validated(Request $request, string $back): array
    {
        $title = trim(mb_substr($request->string('title'), 0, 200));
        // Editor HTML (bold, italic, fonts, lists, tables…), cleaned so it can never run scripts.
        $content = ContractHtml::sanitize((string) $request->input('content', ''));
        $textLength = ContractHtml::textLength($content);
        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Give this content a name, e.g. Maintenance contract.';
        } elseif (mb_strlen($title) > 150) {
            $errors['title'] = 'Use at most 150 characters.';
        }
        if ($content === '') {
            $errors['content'] = 'Paste or type the contract content.';
        } elseif ($textLength > self::MAX_CONTENT || strlen($content) > 2000000) {
            $errors['content'] = 'The content is too long (at most ' . number_format(self::MAX_CONTENT) . ' characters).';
        }
        if ($errors) {
            Session::flashErrors($errors, ['title' => $title, 'content' => $content]);
            Session::toast('error', 'Please fill in the highlighted fields.');
            redirect($back);
        }
        return [$title, $content];
    }
}
