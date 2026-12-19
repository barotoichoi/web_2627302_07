<?php if (current_user() && !is_admin()): ?>
<style>
    .uni-profile-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 9999;
        opacity: 0;
        visibility: hidden;
        transition: all 0.25s ease;
        padding: 16px;
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
    }

    .uni-profile-overlay.active {
        opacity: 1;
        visibility: visible;
    }

    .uni-profile-box {
        position: relative;
        background: #ffffff;
        width: 100%;
        max-width: 600px;
        max-height: 92vh;
        overflow-y: auto;
        border-radius: 24px;
        padding: 28px 28px 24px;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.22);
        transform: scale(0.94);
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .uni-profile-overlay.active .uni-profile-box {
        transform: scale(1);
    }

    .uni-profile-close {
        position: absolute;
        top: 18px;
        right: 18px;
        width: 34px;
        height: 34px;
        background: #f1f5f9;
        border: none;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #475569;
        transition: 0.2s;
    }

    .uni-profile-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .uni-profile-header {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 16px;
        padding-right: 36px;
    }

    .uni-profile-avatar {
        width: 50px;
        height: 50px;
        border-radius: 15px;
        background: #dbeafe;
        color: #005da7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 23px;
        flex-shrink: 0;
    }

    .uni-profile-heading h3 {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 3px;
    }

    .uni-profile-heading p {
        font-size: 12.5px;
        color: #64748b;
        margin: 0;
    }

    .uni-points-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 6px;
    }

    .uni-points-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #fef3c7;
        color: #b45309;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 11px;
        border-radius: 999px;
    }

    .uni-redeem-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border: 1px solid #f59e0b;
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        color: #b45309;
        font-size: 11.5px;
        font-weight: 800;
        padding: 4px 11px;
        border-radius: 999px;
        cursor: pointer;
        transition: all 0.18s ease;
    }

    .uni-redeem-toggle-btn:hover,
    .uni-redeem-toggle-btn.active {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        border-color: #d97706;
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(217, 119, 6, 0.25);
    }

    /* REDEEM POINTS BOX */
    .uni-redeem-box {
        background: linear-gradient(145deg, #fffdf7 0%, #f8faff 100%);
        border: 1.5px solid #fcd34d;
        border-radius: 15px;
        padding: 13px 14px;
        margin-bottom: 15px;
        box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
    }

    .uni-redeem-box[hidden] {
        display: none !important;
    }

    .uni-redeem-box-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding-bottom: 9px;
        margin-bottom: 10px;
        border-bottom: 1px dashed #e5e7eb;
    }

    .uni-redeem-box-title {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
        font-size: 13px;
        font-weight: 800;
        color: #0f172a;
    }

    .uni-redeem-box-title i {
        color: #d97706;
        font-size: 15px;
    }

    .uni-redeem-rate-note {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
    }

    .uni-redeem-head-right {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .uni-owned-count-pill {
        background: #e0f2fe;
        color: #0369a1;
        font-size: 11px;
        font-weight: 700;
        padding: 2.5px 9px;
        border-radius: 999px;
    }

    .uni-redeem-close-mini {
        width: 24px;
        height: 24px;
        border: none;
        border-radius: 50%;
        background: #f1f5f9;
        color: #475569;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .uni-redeem-close-mini:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .uni-redeem-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-height: 225px;
        overflow-y: auto;
        padding-right: 2px;
    }

    .uni-redeem-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        transition: border-color 0.16s ease;
    }

    .uni-redeem-item:hover {
        border-color: #93c5fd;
    }

    .uni-redeem-item-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .uni-redeem-code-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }

    .uni-redeem-code-tag {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 5px;
        background: #eef4ff;
        border: 1px dashed #93b4f5;
        color: #005da7;
        font-size: 11.5px;
        font-weight: 800;
        letter-spacing: 0.5px;
    }

    .uni-redeem-owned-tag {
        display: inline-block;
        padding: 1.5px 7px;
        border-radius: 999px;
        background: #dcfce7;
        color: #15803d;
        font-size: 10.5px;
        font-weight: 700;
    }

    .uni-redeem-item-info strong {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
    }

    .uni-redeem-item-info small {
        font-size: 11px;
        color: #64748b;
        line-height: 1.35;
    }

    .uni-redeem-action-btn {
        border: none;
        border-radius: 9px;
        background: linear-gradient(135deg, #005da7 0%, #004c8a 100%);
        color: #ffffff;
        font-size: 11.5px;
        font-weight: 700;
        padding: 7px 12px;
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.16s ease;
    }

    .uni-redeem-action-btn:hover:not(:disabled) {
        filter: brightness(1.08);
        transform: translateY(-1px);
    }

    .uni-redeem-action-btn:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        border: 1px solid #e2e8f0;
        cursor: not-allowed;
        transform: none;
    }

    .uni-redeem-empty {
        text-align: center;
        padding: 16px 10px;
        font-size: 12.5px;
        color: #64748b;
    }

    /* TABS */
    .uni-profile-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: #eef2ff;
        padding: 4px;
        border-radius: 13px;
        gap: 4px;
        margin-bottom: 16px;
    }

    .uni-profile-tab-btn {
        border: none;
        background: transparent;
        padding: 9.5px 12px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        transition: all 0.18s ease;
    }

    .uni-profile-tab-btn.active {
        background: #ffffff;
        color: #005da7;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    .uni-addr-count-badge {
        background: #dfe8ff;
        color: #005da7;
        font-size: 11px;
        font-weight: 800;
        padding: 1px 7px;
        border-radius: 999px;
    }

    .uni-profile-panel {
        display: none;
    }

    .uni-profile-panel.active {
        display: block;
    }

    .uni-profile-section-title {
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #005da7;
        margin: 14px 0 10px;
        padding-bottom: 6px;
        border-bottom: 1px solid #edf2f7;
    }

    .uni-profile-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .uni-profile-field {
        text-align: left;
    }

    .uni-profile-field.full {
        grid-column: 1 / -1;
    }

    .uni-profile-field label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12.5px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 6px;
    }

    .uni-locked-note {
        font-size: 11px;
        font-weight: 600;
        color: #94a3b8;
    }

    .uni-profile-input-wrap {
        display: flex;
        align-items: center;
        gap: 9px;
        background: #f1f5ff;
        border: 1.5px solid transparent;
        border-radius: 11px;
        padding: 0 12px;
        transition: 0.18s;
    }

    .uni-profile-input-wrap:focus-within {
        background: #ffffff;
        border-color: #005da7;
        box-shadow: 0 0 0 3px rgba(0, 93, 167, 0.12);
    }

    .uni-profile-input-wrap.is-locked {
        background: #f1f5f9;
        border-color: #e2e8f0;
        cursor: not-allowed;
    }

    .uni-profile-input-wrap i {
        color: #64748b;
        font-size: 15px;
        flex-shrink: 0;
    }

    .uni-profile-input-wrap input {
        width: 100%;
        padding: 10px 0;
        border: none;
        outline: none;
        background: transparent;
        font-size: 13.5px;
        color: #0f172a;
    }

    .uni-profile-input-wrap.is-locked input {
        color: #64748b;
        font-weight: 600;
        cursor: not-allowed;
    }

    .uni-profile-pass-toggle {
        cursor: pointer;
        color: #64748b;
    }

    .uni-profile-pass-toggle:hover {
        color: #0f172a;
    }

    .uni-profile-alert {
        display: none;
        font-size: 13px;
        font-weight: 600;
        padding: 10px 13px;
        border-radius: 10px;
        margin-bottom: 14px;
    }

    .uni-profile-alert.show {
        display: block;
    }

    .uni-profile-alert.error {
        background: #fee2e2;
        color: #b91c1c;
    }

    .uni-profile-alert.success {
        background: #dcfce7;
        color: #15803d;
    }

    .uni-profile-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 18px;
        padding-top: 14px;
        border-top: 1px solid #edf2f7;
    }

    .uni-profile-cancel {
        border: 1px solid #dbe2ef;
        background: #ffffff;
        color: #334155;
        font-size: 13.5px;
        font-weight: 600;
        padding: 9.5px 17px;
        border-radius: 11px;
        cursor: pointer;
    }

    .uni-profile-cancel:hover {
        background: #f8fafc;
    }

    .uni-profile-save {
        border: none;
        background: #005da7;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 700;
        padding: 9.5px 20px;
        border-radius: 11px;
        cursor: pointer;
        box-shadow: 0 6px 16px rgba(0, 93, 167, 0.24);
        transition: 0.18s;
    }

    .uni-profile-save:hover:not(:disabled) {
        background: #004c8a;
        transform: translateY(-1px);
    }

    .uni-profile-save:disabled {
        opacity: 0.65;
        cursor: not-allowed;
    }

    /* ADDRESS BOOK */
    .uni-addr-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 12px;
    }

    .uni-addr-toolbar p {
        margin: 0;
        font-size: 12.5px;
        color: #64748b;
    }

    .uni-btn-add-addr {
        border: none;
        background: #005da7;
        color: #ffffff;
        font-size: 12.5px;
        font-weight: 700;
        padding: 8px 14px;
        border-radius: 9px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .uni-btn-add-addr:hover {
        background: #004c8a;
    }

    .uni-addr-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .uni-addr-empty {
        text-align: center;
        padding: 28px 16px;
        background: #f8faff;
        border: 1.5px dashed #dbe4f3;
        border-radius: 13px;
        color: #64748b;
        font-size: 13px;
    }

    .uni-addr-card {
        border: 1.5px solid #e5eaf3;
        border-radius: 13px;
        padding: 13px 15px;
        background: #ffffff;
        transition: border-color 0.18s, background 0.18s;
    }

    .uni-addr-card.is-default {
        border-color: #005da7;
        background: #f7faff;
    }

    .uni-addr-card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 6px;
    }

    .uni-addr-recipient {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        font-size: 13.5px;
    }

    .uni-addr-recipient strong {
        color: #0f172a;
    }

    .uni-addr-phone {
        color: #64748b;
        font-size: 12.5px;
    }

    .uni-addr-default-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #005da7;
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 700;
        padding: 2.5px 9px;
        border-radius: 999px;
    }

    .uni-addr-text {
        font-size: 13px;
        color: #334155;
        margin: 0 0 10px;
        line-height: 1.45;
    }

    .uni-addr-card-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        padding-top: 8px;
        border-top: 1px solid #eef2f8;
    }

    .uni-btn-set-default {
        border: 1px solid #c7d9f8;
        background: #eef4ff;
        color: #005da7;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 11px;
        border-radius: 7px;
        cursor: pointer;
    }

    .uni-btn-set-default:hover {
        background: #005da7;
        color: #ffffff;
    }

    .uni-addr-action-group {
        display: inline-flex;
        gap: 6px;
        margin-left: auto;
    }

    .uni-addr-mini-btn {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        font-size: 12px;
        font-weight: 600;
        padding: 4.5px 10px;
        border-radius: 7px;
        cursor: pointer;
    }

    .uni-addr-mini-btn:hover {
        background: #f1f5f9;
    }

    .uni-addr-mini-btn.danger {
        color: #dc2626;
        border-color: #fecaca;
        background: #fff5f5;
    }

    .uni-addr-mini-btn.danger:hover {
        background: #fee2e2;
    }

    .uni-addr-form-box {
        background: #f8faff;
        border: 1.5px solid #dbe6fb;
        border-radius: 14px;
        padding: 15px;
        margin-bottom: 14px;
    }

    .uni-addr-form-box[hidden] {
        display: none !important;
    }

    .uni-addr-form-title {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 12px;
    }

    .uni-addr-default-check {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #1e293b;
        cursor: pointer;
        margin-top: 12px;
        user-select: none;
    }

    .uni-addr-default-check input {
        width: 16px;
        height: 16px;
        accent-color: #005da7;
        cursor: pointer;
    }

    .account-profile-trigger {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 11px;
        border-radius: 9px;
        background: #f0f4ff;
        color: #0865c9 !important;
        transition: background 0.18s ease;
    }

    .account-profile-trigger:hover {
        background: #e0ebff;
    }

    @media (max-width: 576px) {
        .uni-profile-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="uni-profile-overlay" id="profileModal">
    <div class="uni-profile-box">
        <button type="button" class="uni-profile-close" id="closeProfileModal" aria-label="Close">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="uni-profile-header">
            <div class="uni-profile-avatar">
                <i class="bi bi-person-gear"></i>
            </div>
            <div class="uni-profile-heading">
                <h3>Account Information</h3>
                <p>Manage your personal profile and delivery address book</p>
                <div class="uni-points-row">
                    <span class="uni-points-pill">
                        <i class="bi bi-stars"></i>
                        Loyalty Points: <strong id="profileLoyaltyPoints">0</strong> pts
                    </span>
                    <button type="button" class="uni-redeem-toggle-btn" id="toggleRedeemBoxBtn">
                        <i class="bi bi-gift-fill"></i> Redeem Points
                    </button>
                </div>
            </div>
        </div>

        <!-- SMALL ACTIVE PROMOTIONS REDEEM BOX -->
        <div class="uni-redeem-box" id="profileRedeemBox" hidden>
            <div class="uni-redeem-box-head">
                <div class="uni-redeem-box-title">
                    <i class="bi bi-ticket-perforated-fill"></i>
                    <span>Redeem Points for Promotions</span>
                    <span class="uni-redeem-rate-note">(1,000 VND = 1 pt)</span>
                </div>
                <div class="uni-redeem-head-right">
                    <span class="uni-owned-count-pill" id="profileOwnedCountPill">Owned: 0 vouchers</span>
                    <button type="button" class="uni-redeem-close-mini" id="closeRedeemBoxBtn" title="Collapse">&times;</button>
                </div>
            </div>
            <div class="uni-redeem-list" id="profileRedeemList">
                <div class="uni-redeem-empty">Loading available promotions...</div>
            </div>
        </div>

        <div class="uni-profile-tabs" role="tablist">
            <button type="button" class="uni-profile-tab-btn active" data-profile-tab="info">
                <i class="bi bi-person-vcard"></i> Profile &amp; Security
            </button>
            <button type="button" class="uni-profile-tab-btn" data-profile-tab="addresses">
                <i class="bi bi-geo-alt"></i> Address Book
                <span class="uni-addr-count-badge" id="profileAddrCountBadge">0</span>
            </button>
        </div>

        <div class="uni-profile-alert" id="profileAlert"></div>

        <!-- TAB 1: BASIC INFO & PASSWORD -->
        <div class="uni-profile-panel active" id="profilePanel-info">
            <form id="customerProfileForm">
                <div class="uni-profile-section-title">Basic Information</div>
                <div class="uni-profile-grid">
                    <div class="uni-profile-field">
                        <label for="profileAccount">
                            <span>Login Username</span>
                            <span class="uni-locked-note"><i class="bi bi-lock-fill"></i> Fixed</span>
                        </label>
                        <div class="uni-profile-input-wrap is-locked">
                            <i class="bi bi-person-lock"></i>
                            <input
                                type="text"
                                id="profileAccount"
                                value="<?= htmlspecialchars(current_user()['account'] ?? '') ?>"
                                readonly
                                tabindex="-1"
                            >
                        </div>
                    </div>

                    <div class="uni-profile-field">
                        <label for="profileName">Full Name *</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-person"></i>
                            <input
                                type="text"
                                id="profileName"
                                value="<?= htmlspecialchars(current_user()['name'] ?? '') ?>"
                                placeholder="Enter full name"
                                required
                            >
                        </div>
                    </div>

                    <div class="uni-profile-field">
                        <label for="profileEmail">Email</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-envelope"></i>
                            <input
                                type="email"
                                id="profileEmail"
                                value="<?= htmlspecialchars(current_user()['email'] ?? '') ?>"
                                placeholder="example@email.com"
                            >
                        </div>
                    </div>

                    <div class="uni-profile-field">
                        <label for="profilePhone">Phone Number</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-telephone"></i>
                            <input
                                type="tel"
                                id="profilePhone"
                                value="<?= htmlspecialchars(current_user()['phone'] ?? '') ?>"
                                placeholder="Enter phone number"
                            >
                        </div>
                    </div>
                </div>

                <div class="uni-profile-section-title">Change Password (leave blank to keep current)</div>
                <div class="uni-profile-grid">
                    <div class="uni-profile-field">
                        <label for="profilePassword">New Password</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-key"></i>
                            <input
                                type="password"
                                id="profilePassword"
                                minlength="6"
                                placeholder="Minimum 6 characters"
                            >
                            <i class="bi bi-eye uni-profile-pass-toggle" data-toggle-input="profilePassword"></i>
                        </div>
                    </div>

                    <div class="uni-profile-field">
                        <label for="profileConfirmPassword">Confirm New Password</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-shield-lock"></i>
                            <input
                                type="password"
                                id="profileConfirmPassword"
                                minlength="6"
                                placeholder="Re-enter new password"
                            >
                            <i class="bi bi-eye uni-profile-pass-toggle" data-toggle-input="profileConfirmPassword"></i>
                        </div>
                    </div>
                </div>

                <div class="uni-profile-actions">
                    <button type="button" class="uni-profile-cancel js-close-profile">Close</button>
                    <button type="submit" class="uni-profile-save" id="saveProfileBtn">
                        <i class="bi bi-check2-circle me-1"></i> Save Profile
                    </button>
                </div>
            </form>
        </div>

        <!-- TAB 2: MULTI-ADDRESS BOOK -->
        <div class="uni-profile-panel" id="profilePanel-addresses">
            <div class="uni-addr-toolbar">
                <p>Save multiple addresses; only <strong>1 address</strong> can be selected as default.</p>
                <button type="button" class="uni-btn-add-addr" id="openAddAddrFormBtn">
                    <i class="bi bi-plus-lg"></i> Add Address
                </button>
            </div>

            <!-- INLINE ADD / EDIT ADDRESS FORM -->
            <div class="uni-addr-form-box" id="addrFormBox" hidden>
                <h4 class="uni-addr-form-title" id="addrFormTitle">Add New Address</h4>
                <form id="customerAddrForm">
                    <input type="hidden" id="editAddrId">
                    <div class="uni-profile-grid">
                        <div class="uni-profile-field">
                            <label for="addrRecipientName">Recipient Name *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-person"></i>
                                <input type="text" id="addrRecipientName" placeholder="Recipient full name" required>
                            </div>
                        </div>

                        <div class="uni-profile-field">
                            <label for="addrRecipientPhone">Recipient Phone *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-telephone"></i>
                                <input type="tel" id="addrRecipientPhone" placeholder="Phone number" required>
                            </div>
                        </div>

                        <div class="uni-profile-field full">
                            <label for="addrStreet">Street Address *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-geo-alt"></i>
                                <input type="text" id="addrStreet" placeholder="e.g. 123 Nguyen Trai" required>
                            </div>
                        </div>

                        <div class="uni-profile-field">
                            <label for="addrWard">Ward</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-pin-map"></i>
                                <input type="text" id="addrWard" placeholder="Ward">
                            </div>
                        </div>

                        <div class="uni-profile-field">
                            <label for="addrDistrict">District *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-map"></i>
                                <input type="text" id="addrDistrict" placeholder="District" required>
                            </div>
                        </div>

                        <div class="uni-profile-field full">
                            <label for="addrCity">City / Province *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-buildings"></i>
                                <input type="text" id="addrCity" placeholder="e.g. Ho Chi Minh City" required>
                            </div>
                        </div>
                    </div>

                    <label class="uni-addr-default-check">
                        <input type="checkbox" id="addrIsDefault">
                        <span>Set as default address</span>
                    </label>

                    <div class="uni-profile-actions" style="margin-top: 14px;">
                        <button type="button" class="uni-profile-cancel" id="cancelAddrFormBtn">Cancel</button>
                        <button type="submit" class="uni-profile-save" id="saveAddrBtn">
                            <i class="bi bi-save me-1"></i> Save Address
                        </button>
                    </div>
                </form>
            </div>

            <div class="uni-addr-list" id="profileAddrList"></div>

            <div class="uni-profile-actions">
                <button type="button" class="uni-profile-cancel js-close-profile">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="js/profile_modal.js"></script>
<?php endif; ?>
