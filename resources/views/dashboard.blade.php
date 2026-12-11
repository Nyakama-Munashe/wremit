<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101916">
    <title>Wiremit Transfers</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body>
    <div class="app-shell">
        <header class="topbar">
            <a class="brand" href="/" aria-label="Wiremit home">
                <img class="brand-logo" src="{{ asset('images/wiremit-logo.png') }}" alt="Wiremit official payments partner">
            </a>
            <div class="topbar-right">
                <span class="connection-pill"><span class="connection-dot" id="health-dot"></span><span id="health-label">Connecting to API</span></span>
            </div>
        </header>

        <main class="dashboard">
            <section class="intro-row">
                <div>
                    <p class="eyebrow">USD TRANSFERS</p>
                    <h1>Transfer overview</h1>
                    <p class="intro-copy">Create and track customer transfers to saved recipients.</p>
                </div>
                <label class="customer-picker" for="customer-select">
                    <span>DEMO CUSTOMER</span>
                    <select id="customer-select">
                        <option value="1">Amina Dube</option>
                        <option value="2">Tariro Moyo</option>
                        <option value="3">Kuda Ncube</option>
                    </select>
                </label>
            </section>

            <div class="notice" id="notice" role="status" aria-live="polite" hidden></div>

            <section class="metrics" aria-label="Transfer summary">
                <article class="metric-card metric-highlight">
                    <span class="metric-label">TOTAL SENT</span>
                    <strong id="metric-sent">$0.00</strong>
                    <span class="metric-note">Principal amount</span>
                </article>
                <article class="metric-card">
                    <span class="metric-label">FEES COLLECTED</span>
                    <strong id="metric-fees">$0.00</strong>
                    <span class="metric-note">3% · $2 minimum</span>
                </article>
                <article class="metric-card">
                    <span class="metric-label">TRANSFERS</span>
                    <strong id="metric-count">0</strong>
                    <span class="metric-note">For selected customer</span>
                </article>
                <article class="metric-card">
                    <span class="metric-label">PENDING</span>
                    <strong id="metric-pending">0</strong>
                    <span class="metric-note">Awaiting payment</span>
                </article>
            </section>

            <section class="content-grid">
                <article class="panel create-panel">
                    <div class="panel-heading">
                        <div class="panel-icon">＋</div>
                        <div><p class="eyebrow">NEW REQUEST</p><h2>Create a transfer</h2></div>
                    </div>
                    <p class="panel-description">The fee and total update as you enter an amount.</p>

                    <form id="transfer-form">
                        <div class="recipient-select-heading">
                            <label class="field-label" for="recipient-select">Saved recipient</label>
                            <div class="recipient-actions">
                                <button class="edit-recipient-trigger" id="edit-recipient-trigger" type="button" disabled>Edit payout</button>
                                <button class="add-recipient-trigger" id="show-recipient-editor" type="button">＋ Add recipient</button>
                            </div>
                        </div>
                        <select id="recipient-select" required>
                            <option value="" selected disabled>Choose a saved recipient</option>
                        </select>

                        <section class="recipient-editor" id="recipient-editor" hidden aria-label="Add or edit a saved recipient">
                            <div class="recipient-editor-heading"><strong id="recipient-editor-title">New recipient</strong><button type="button" id="close-recipient-editor" aria-label="Close recipient form">×</button></div>
                            <label class="field-label" for="recipient-name">Recipient name</label>
                            <input class="detail-input" id="recipient-name" type="text" maxlength="255" placeholder="Full name" autocomplete="name" required disabled>
                            <label class="field-label" for="payout-method">Payout method</label>
                            <select class="detail-select" id="payout-method" disabled>
                                <option value="BANK_TRANSFER">Bank transfer</option>
                                <option value="MOBILE_MONEY">Mobile money</option>
                                <option value="CASH_PICKUP">Cash pickup</option>
                            </select>
                            <div class="payout-fields" data-payout-method="BANK_TRANSFER">
                                <label class="field-label" for="bank-name">Bank name</label>
                                <input class="detail-input" id="bank-name" data-required="true" type="text" maxlength="120" placeholder="Bank" disabled>
                                <label class="field-label" for="account-name">Account name</label>
                                <input class="detail-input" id="account-name" data-required="true" type="text" maxlength="120" placeholder="Name on account" disabled>
                                <label class="field-label" for="account-number">Account number</label>
                                <input class="detail-input" id="account-number" data-required="true" type="text" maxlength="64" placeholder="Account number" disabled>
                                <label class="field-label" for="branch-code">Branch code <span class="optional-label">OPTIONAL</span></label>
                                <input class="detail-input" id="branch-code" type="text" maxlength="64" placeholder="Branch code" disabled>
                            </div>
                            <div class="payout-fields" data-payout-method="MOBILE_MONEY" hidden>
                                <label class="field-label" for="mobile-provider">Mobile money provider</label>
                                <input class="detail-input" id="mobile-provider" data-required="true" type="text" maxlength="120" placeholder="Provider" disabled>
                                <label class="field-label" for="mobile-phone">Phone number</label>
                                <input class="detail-input" id="mobile-phone" data-required="true" type="tel" pattern="\+[1-9][0-9]{7,14}" placeholder="+263771234567" disabled>
                            </div>
                            <div class="payout-fields" data-payout-method="CASH_PICKUP" hidden>
                                <label class="field-label" for="pickup-network">Pickup network</label>
                                <input class="detail-input" id="pickup-network" data-required="true" type="text" maxlength="120" placeholder="Pickup provider" disabled>
                                <label class="field-label" for="pickup-phone">Phone number</label>
                                <input class="detail-input" id="pickup-phone" data-required="true" type="tel" pattern="\+[1-9][0-9]{7,14}" placeholder="+263771234567" disabled>
                            </div>
                            <p class="recipient-help" id="recipient-help" hidden>For privacy, saved payout details are not shown here. Enter the details again to replace them.</p>
                            <button class="save-recipient-button" id="save-recipient" type="button">Save recipient</button>
                            <p class="recipient-message" id="recipient-message" aria-live="polite"></p>
                        </section>

                        <label class="field-label amount-label" for="amount-input">Amount <span>USD</span></label>
                        <div class="amount-input-wrap"><span>$</span><input id="amount-input" name="amount" type="number" min="10" max="1000" step="0.01" placeholder="0.00" required></div>
                        <p class="field-hint">Between $10.00 and $1,000.00</p>

                        <div class="quote-box">
                            <div><span>Transfer fee</span><strong id="quote-fee">$2.00</strong></div>
                            <div class="quote-total"><span>Customer pays</span><strong id="quote-total">$12.00</strong></div>
                        </div>

                        <button class="primary-button" id="submit-button" type="submit">Create transfer <span>→</span></button>
                    </form>
                    <p class="form-message" id="form-message" aria-live="polite"></p>
                    <div class="security-note"><span>✓</span> New transfers start in <strong>PENDING</strong> status.</div>
                </article>

                <article class="panel transfers-panel">
                    <div class="transfers-heading">
                        <div><p class="eyebrow">ACTIVITY</p><h2>Recent transfers</h2></div>
                        <label class="filter-picker" for="status-filter"><span>STATUS</span>
                            <select id="status-filter">
                                <option value="">All statuses</option>
                                <option value="PENDING">Pending</option>
                                <option value="PAID">Paid</option>
                                <option value="FAILED">Failed</option>
                                <option value="CANCELLED">Cancelled</option>
                            </select>
                        </label>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>RECIPIENT</th><th>AMOUNT</th><th>FEE</th><th>STATUS</th><th>CREATED</th><th></th></tr></thead>
                            <tbody id="transfers-body"><tr><td class="table-message" colspan="6">Loading transfers…</td></tr></tbody>
                        </table>
                    </div>
                    <div class="empty-state" id="empty-state" hidden>
                        <span class="empty-icon">↗</span><strong>No transfers yet</strong><p>Create a transfer to see it here.</p>
                    </div>
                    <div class="table-footer"><span><i class="live-dot"></i><span id="refresh-status" aria-live="polite">Live API data</span></span><button id="refresh-button" type="button">↻ Refresh</button></div>
                </article>
            </section>

            <footer class="page-footer"><span>WIREMIT <span class="footer-separator">/</span> TRANSFER SERVICE DEMO</span><span>API · SQLite · Laravel</span></footer>
        </main>
    </div>
    <script src="{{ asset('js/dashboard.js') }}" defer></script>
</body>
</html>
