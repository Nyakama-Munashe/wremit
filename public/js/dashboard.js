const currency = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });
const customerSelect = document.querySelector('#customer-select');
const recipientSelect = document.querySelector('#recipient-select');
const amountInput = document.querySelector('#amount-input');
const statusFilter = document.querySelector('#status-filter');
const transfersBody = document.querySelector('#transfers-body');
const emptyState = document.querySelector('#empty-state');
const notice = document.querySelector('#notice');
const formMessage = document.querySelector('#form-message');
const submitButton = document.querySelector('#submit-button');
const recipientEditor = document.querySelector('#recipient-editor');
const payoutMethodSelect = document.querySelector('#payout-method');
const recipientMessage = document.querySelector('#recipient-message');
const editRecipientButton = document.querySelector('#edit-recipient-trigger');
const refreshButton = document.querySelector('#refresh-button');
const refreshStatus = document.querySelector('#refresh-status');
let currentRecipients = [];
let editingRecipientId = null;

function amountToCents(value) {
    const [dollars = '0', cents = ''] = String(value).split('.');
    return Number(dollars) * 100 + Number(cents.padEnd(2, '0').slice(0, 2));
}

function formatCents(cents) {
    return currency.format(cents / 100);
}

function updateQuote() {
    const amount = amountToCents(amountInput.value || '0');
    const fee = Math.max(200, Math.floor((amount * 3 + 50) / 100));
    document.querySelector('#quote-fee').textContent = formatCents(fee);
    document.querySelector('#quote-total').textContent = formatCents(amount + fee);
}

function setNotice(message, isError = false) {
    notice.textContent = message;
    notice.classList.toggle('error', isError);
    notice.hidden = message.length === 0;
}

function setFormMessage(message, isError = false) {
    formMessage.textContent = message;
    formMessage.classList.toggle('error', isError);
}

function payoutMethodLabel(method) {
    return {
        BANK_TRANSFER: 'Bank transfer',
        MOBILE_MONEY: 'Mobile money',
        CASH_PICKUP: 'Cash pickup',
    }[method] ?? method;
}

function updateRecipientActions() {
    editRecipientButton.disabled = !currentRecipients.some((recipient) => String(recipient.id) === recipientSelect.value);
}

function resetRecipientEditor() {
    editingRecipientId = null;
    setRecipientEditorOpen(false);
    document.querySelector('#recipient-editor-title').textContent = 'New recipient';
    document.querySelector('#recipient-help').hidden = true;
    document.querySelector('#recipient-name').value = '';
    payoutMethodSelect.value = 'BANK_TRANSFER';
    document.querySelector('#save-recipient').textContent = 'Save recipient';
    recipientMessage.textContent = '';
    recipientMessage.classList.remove('error');

    for (const input of document.querySelectorAll('.payout-fields input')) {
        input.value = '';
    }

    updatePayoutFields();
}

function openNewRecipientEditor() {
    resetRecipientEditor();
    setRecipientEditorOpen(true);
    updatePayoutFields();
}

function openEditRecipientEditor() {
    const recipient = currentRecipients.find((item) => String(item.id) === recipientSelect.value);
    if (!recipient) {
        return;
    }

    editingRecipientId = recipient.id;
    document.querySelector('#recipient-editor-title').textContent = `Edit payout: ${recipient.name}`;
    document.querySelector('#recipient-help').hidden = false;
    document.querySelector('#recipient-name').value = recipient.name;
    payoutMethodSelect.value = recipient.payoutMethod;
    document.querySelector('#save-recipient').textContent = 'Update recipient';
    recipientMessage.textContent = '';
    recipientMessage.classList.remove('error');

    for (const input of document.querySelectorAll('.payout-fields input')) {
        input.value = '';
    }

    setRecipientEditorOpen(true);
    updatePayoutFields();
}

function setRecipientEditorOpen(isOpen) {
    recipientEditor.hidden = !isOpen;

    for (const control of recipientEditor.querySelectorAll('input, select')) {
        control.disabled = !isOpen;
    }
}

async function loadRecipients(preselectedId = null) {
    const customerId = customerSelect.value;
    recipientSelect.disabled = true;
    submitButton.disabled = true;
    editRecipientButton.disabled = true;

    try {
        const response = await fetch(`/customers/${customerId}/recipients`, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });

        if (!response.ok) {
            throw new Error('Could not load saved recipients from the API.');
        }

        const recipients = await response.json();
        if (customerSelect.value !== customerId) {
            return false;
        }

        currentRecipients = recipients;
        recipientSelect.replaceChildren();

        if (recipients.length === 0) {
            recipientSelect.add(new Option('No saved recipients yet', ''));
        } else {
            const placeholder = new Option('Choose a saved recipient', '');
            placeholder.disabled = true;
            placeholder.selected = true;
            recipientSelect.add(placeholder);

            for (const recipient of recipients) {
                const option = new Option(`${recipient.name} · ${payoutMethodLabel(recipient.payoutMethod)}`, recipient.id);
                option.selected = String(recipient.id) === String(preselectedId);
                recipientSelect.add(option);
            }
        }

        recipientSelect.disabled = false;
        submitButton.disabled = !recipientSelect.value;
        updateRecipientActions();
        setNotice('');
        return true;
    } catch (error) {
        currentRecipients = [];
        recipientSelect.replaceChildren(new Option('Recipients unavailable', ''));
        updateRecipientActions();
        setNotice(error.message, true);
        return false;
    } finally {
        recipientSelect.disabled = false;
    }
}

function updatePayoutFields() {
    for (const section of document.querySelectorAll('.payout-fields')) {
        const isActive = section.dataset.payoutMethod === payoutMethodSelect.value;
        section.hidden = !isActive;

        for (const input of section.querySelectorAll('input')) {
            input.required = !recipientEditor.hidden && isActive && input.dataset.required === 'true';
        }
    }
}

function payoutDetails() {
    if (payoutMethodSelect.value === 'BANK_TRANSFER') {
        const details = {
            bankName: document.querySelector('#bank-name').value.trim(),
            accountName: document.querySelector('#account-name').value.trim(),
            accountNumber: document.querySelector('#account-number').value.trim(),
        };
        const branchCode = document.querySelector('#branch-code').value.trim();
        if (branchCode) {
            details.branchCode = branchCode;
        }
        return details;
    }

    if (payoutMethodSelect.value === 'MOBILE_MONEY') {
        return {
            provider: document.querySelector('#mobile-provider').value.trim(),
            phoneNumber: document.querySelector('#mobile-phone').value.trim(),
        };
    }

    return {
        pickupNetwork: document.querySelector('#pickup-network').value.trim(),
        phoneNumber: document.querySelector('#pickup-phone').value.trim(),
    };
}

async function saveRecipient() {
    recipientMessage.textContent = '';
    recipientMessage.classList.remove('error');
    const name = document.querySelector('#recipient-name').value.trim();

    if (!name) {
        recipientMessage.textContent = 'Enter the recipient’s name.';
        recipientMessage.classList.add('error');
        return;
    }

    const saveButton = document.querySelector('#save-recipient');
    const customerId = customerSelect.value;
    const recipientId = editingRecipientId;
    const isEditing = recipientId !== null;
    saveButton.disabled = true;

    try {
        const endpoint = isEditing
            ? `/customers/${customerId}/recipients/${recipientId}`
            : `/customers/${customerId}/recipients`;
        const response = await fetch(endpoint, {
            method: isEditing ? 'PUT' : 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({
                name,
                payoutMethod: payoutMethodSelect.value,
                accountDetails: payoutDetails(),
            }),
        });
        const result = await response.json();

        if (!response.ok) {
            const firstError = Object.values(result.errors ?? {}).flat()[0];
            throw new Error(firstError ?? result.message ?? 'The recipient could not be saved.');
        }

        resetRecipientEditor();
        setFormMessage(isEditing ? `${result.name} payout details updated.` : `${result.name} saved as a recipient.`);
        await loadRecipients(result.id);
        await loadTransfers();
    } catch (error) {
        recipientMessage.textContent = error.message;
        recipientMessage.classList.add('error');
    } finally {
        saveButton.disabled = false;
    }
}

function makeCell(className, text) {
    const cell = document.createElement('td');
    cell.className = className;
    cell.textContent = text;
    return cell;
}

function renderTransfers(transfers) {
    transfersBody.replaceChildren();
    emptyState.hidden = transfers.length !== 0;

    for (const transfer of transfers) {
        const row = document.createElement('tr');
        const recipient = currentRecipients.find((item) => item.id === transfer.recipientId);
        const name = recipient?.name ?? `Recipient #${transfer.recipientId}`;

        const recipientCell = document.createElement('td');
        const recipientWrap = document.createElement('div');
        recipientWrap.className = 'recipient-cell';
        const avatar = document.createElement('span');
        avatar.className = 'recipient-avatar';
        avatar.textContent = name.split(' ').map((part) => part[0]).join('').slice(0, 2).toUpperCase();
        const recipientName = document.createElement('span');
        recipientName.className = 'recipient-name';
        recipientName.textContent = name;
        recipientWrap.append(avatar, recipientName);
        recipientCell.append(recipientWrap);
        row.append(recipientCell);
        row.append(makeCell('amount-cell', currency.format(Number(transfer.amount))));
        row.append(makeCell('fee-cell', currency.format(Number(transfer.fee))));

        const statusCell = document.createElement('td');
        const badge = document.createElement('span');
        badge.className = `status-badge status-${String(transfer.status).toLowerCase()}`;
        badge.textContent = transfer.status;
        statusCell.append(badge);
        row.append(statusCell);

        const createdAt = new Date(transfer.createdAt);
        row.append(makeCell('date-cell', createdAt.toLocaleDateString(undefined, { month: 'short', day: 'numeric' })));

        const actionCell = document.createElement('td');
        if (transfer.status === 'PENDING') {
            const cancelButton = document.createElement('button');
            cancelButton.className = 'cancel-button';
            cancelButton.type = 'button';
            cancelButton.textContent = 'Cancel';
            cancelButton.addEventListener('click', () => cancelTransfer(transfer.id));
            actionCell.append(cancelButton);
        }
        row.append(actionCell);
        transfersBody.append(row);
    }
}

async function fetchTransfers(customerId, status = '') {
    const query = status ? `?status=${encodeURIComponent(status)}` : '';
    const response = await fetch(`/customers/${customerId}/transfers${query}`, {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
    });

    if (!response.ok) {
        throw new Error('Could not load transfers from the API.');
    }

    return response.json();
}

async function loadTransfers() {
    const customerId = customerSelect.value;

    try {
        const allTransfers = await fetchTransfers(customerId);
        const visibleTransfers = statusFilter.value
            ? await fetchTransfers(customerId, statusFilter.value)
            : allTransfers;

        if (customerSelect.value !== customerId) {
            return false;
        }

        const totalSent = allTransfers.reduce((sum, transfer) => sum + amountToCents(transfer.amount), 0);
        const totalFees = allTransfers.reduce((sum, transfer) => sum + amountToCents(transfer.fee), 0);
        document.querySelector('#metric-sent').textContent = formatCents(totalSent);
        document.querySelector('#metric-fees').textContent = formatCents(totalFees);
        document.querySelector('#metric-count').textContent = allTransfers.length;
        document.querySelector('#metric-pending').textContent = allTransfers.filter((transfer) => transfer.status === 'PENDING').length;
        renderTransfers(visibleTransfers);
        setNotice('');
        return true;
    } catch (error) {
        renderTransfers([]);
        setNotice(error.message, true);
        return false;
    }
}

async function loadCustomerData() {
    await loadRecipients();
    await loadTransfers();
}

async function checkHealth() {
    const dot = document.querySelector('#health-dot');
    const label = document.querySelector('#health-label');

    try {
        const response = await fetch('/health', { headers: { Accept: 'application/json' }, cache: 'no-store' });
        const result = await response.json();
        dot.classList.toggle('online', response.ok && result.status === 'ok');
        dot.classList.toggle('offline', !response.ok);
        label.textContent = response.ok ? 'API connected' : 'API unavailable';
        return response.ok && result.status === 'ok';
    } catch {
        dot.classList.remove('online');
        dot.classList.add('offline');
        label.textContent = 'API unavailable';
        return false;
    }
}

async function refreshDashboard() {
    if (refreshButton.disabled) {
        return;
    }

    const customerId = customerSelect.value;
    refreshButton.disabled = true;
    refreshButton.textContent = 'Refreshing…';
    refreshStatus.textContent = 'Refreshing live data';

    try {
        const [recipientsLoaded, transfersLoaded, apiAvailable] = await Promise.all([
            loadRecipients(),
            loadTransfers(),
            checkHealth(),
        ]);

        if (customerSelect.value !== customerId) {
            return;
        }

        if (recipientsLoaded && transfersLoaded && apiAvailable) {
            const time = new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' }).format(new Date());
            refreshStatus.textContent = `Updated at ${time}`;
        } else {
            refreshStatus.textContent = 'Refresh incomplete';
        }
    } catch {
        refreshStatus.textContent = 'Refresh failed';
    } finally {
        refreshButton.disabled = false;
        refreshButton.textContent = '↻ Refresh';
    }
}

async function cancelTransfer(id) {
    try {
        const response = await fetch(`/transfers/${id}/cancel`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message ?? 'The transfer could not be cancelled.');
        }

        setNotice(`Transfer #${id} cancelled.`);
        await loadTransfers();
    } catch (error) {
        setNotice(error.message, true);
    }
}

customerSelect.addEventListener('change', () => {
    resetRecipientEditor();
    refreshStatus.textContent = 'Live API data';
    loadCustomerData();
});
recipientSelect.addEventListener('change', () => {
    if (editingRecipientId !== null) {
        resetRecipientEditor();
    }
    submitButton.disabled = !recipientSelect.value;
    updateRecipientActions();
});
statusFilter.addEventListener('change', loadTransfers);
amountInput.addEventListener('input', updateQuote);
refreshButton.addEventListener('click', refreshDashboard);
document.querySelector('#show-recipient-editor').addEventListener('click', openNewRecipientEditor);
editRecipientButton.addEventListener('click', openEditRecipientEditor);
document.querySelector('#close-recipient-editor').addEventListener('click', resetRecipientEditor);
payoutMethodSelect.addEventListener('change', updatePayoutFields);
document.querySelector('#save-recipient').addEventListener('click', saveRecipient);

document.querySelector('#transfer-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    setFormMessage('');

    if (!recipientEditor.hidden) {
        setFormMessage('Save or close the recipient editor before creating a transfer.', true);
        return;
    }

    submitButton.disabled = true;

    try {
        const response = await fetch('/transfers', {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({
                customerId: Number(customerSelect.value),
                recipientId: Number(recipientSelect.value),
                amount: amountInput.value,
            }),
        });
        const result = await response.json();

        if (!response.ok) {
            const firstError = Object.values(result.errors ?? {}).flat()[0];
            throw new Error(firstError ?? result.message ?? 'The transfer could not be created.');
        }

        amountInput.value = '';
        updateQuote();
        setFormMessage(`Transfer #${result.id} created.`, false);
        await loadTransfers();
    } catch (error) {
        setFormMessage(error.message, true);
    } finally {
        submitButton.disabled = !recipientSelect.value || currentRecipients.length === 0;
    }
});

updateQuote();
updatePayoutFields();
checkHealth();
loadCustomerData();

window.setInterval(() => {
    if (!document.hidden) {
        checkHealth();
    }
}, 30000);

document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
        checkHealth();
    }
});
