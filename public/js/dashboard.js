const customers = {
    1: { name: 'Amina Dube', recipients: [{ id: 1, name: 'Rudo Dube' }, { id: 2, name: 'Munashe Dube' }] },
    2: { name: 'Tariro Moyo', recipients: [{ id: 3, name: 'Tendai Moyo' }, { id: 4, name: 'Nyasha Moyo' }] },
    3: { name: 'Kuda Ncube', recipients: [] },
};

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

function updateRecipients() {
    const customer = customers[customerSelect.value];
    recipientSelect.replaceChildren();

    if (customer.recipients.length === 0) {
        const option = new Option('No saved recipients', '');
        recipientSelect.add(option);
        submitButton.disabled = true;
        return;
    }

    for (const recipient of customer.recipients) {
        recipientSelect.add(new Option(recipient.name, recipient.id));
    }

    submitButton.disabled = false;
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
        const customer = customers[transfer.customerId];
        const recipient = customer?.recipients.find((item) => item.id === transfer.recipientId);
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
    });

    if (!response.ok) {
        throw new Error('Could not load transfers from the API.');
    }

    return response.json();
}

async function loadTransfers() {
    const customerId = customerSelect.value;

    try {
        const [allTransfers, visibleTransfers] = await Promise.all([
            fetchTransfers(customerId),
            statusFilter.value ? fetchTransfers(customerId, statusFilter.value) : fetchTransfers(customerId),
        ]);

        const totalSent = allTransfers.reduce((sum, transfer) => sum + amountToCents(transfer.amount), 0);
        const totalFees = allTransfers.reduce((sum, transfer) => sum + amountToCents(transfer.fee), 0);
        document.querySelector('#metric-sent').textContent = formatCents(totalSent);
        document.querySelector('#metric-fees').textContent = formatCents(totalFees);
        document.querySelector('#metric-count').textContent = allTransfers.length;
        document.querySelector('#metric-pending').textContent = allTransfers.filter((transfer) => transfer.status === 'PENDING').length;
        renderTransfers(visibleTransfers);
        setNotice('');
    } catch (error) {
        renderTransfers([]);
        setNotice(error.message, true);
    }
}

async function checkHealth() {
    const dot = document.querySelector('#health-dot');
    const label = document.querySelector('#health-label');

    try {
        const response = await fetch('/health', { headers: { Accept: 'application/json' } });
        const result = await response.json();
        dot.classList.toggle('online', response.ok && result.status === 'ok');
        dot.classList.toggle('offline', !response.ok);
        label.textContent = response.ok ? 'API connected' : 'API unavailable';
    } catch {
        dot.classList.add('offline');
        label.textContent = 'API unavailable';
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
    updateRecipients();
    loadTransfers();
});
statusFilter.addEventListener('change', loadTransfers);
amountInput.addEventListener('input', updateQuote);
document.querySelector('#refresh-button').addEventListener('click', loadTransfers);

document.querySelector('#transfer-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    setFormMessage('');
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
        submitButton.disabled = customers[customerSelect.value].recipients.length === 0;
    }
});

updateRecipients();
updateQuote();
checkHealth();
loadTransfers();
