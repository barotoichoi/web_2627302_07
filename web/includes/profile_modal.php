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

    .uni-points-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #fef3c7;
        color: #b45309;
        font-size: 11.5px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        margin-top: 5px;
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
                <h3>Thông tin tài khoản</h3>
                <p>Quản lý hồ sơ cá nhân và sổ địa chỉ nhận hàng</p>
                <span class="uni-points-pill">
                    <i class="bi bi-stars"></i>
                    Điểm tích lũy: <strong id="profileLoyaltyPoints">0</strong> pts
                </span>
            </div>
        </div>

        <div class="uni-profile-tabs" role="tablist">
            <button type="button" class="uni-profile-tab-btn active" data-profile-tab="info">
                <i class="bi bi-person-vcard"></i> Hồ sơ &amp; Bảo mật
            </button>
            <button type="button" class="uni-profile-tab-btn" data-profile-tab="addresses">
                <i class="bi bi-geo-alt"></i> Sổ địa chỉ
                <span class="uni-addr-count-badge" id="profileAddrCountBadge">0</span>
            </button>
        </div>

        <div class="uni-profile-alert" id="profileAlert"></div>

        <!-- TAB 1: BASIC INFO & PASSWORD -->
        <div class="uni-profile-panel active" id="profilePanel-info">
            <form id="customerProfileForm">
                <div class="uni-profile-section-title">Thông tin cơ bản</div>
                <div class="uni-profile-grid">
                    <div class="uni-profile-field">
                        <label for="profileAccount">
                            <span>Username đăng nhập</span>
                            <span class="uni-locked-note"><i class="bi bi-lock-fill"></i> Cố định</span>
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
                        <label for="profileName">Họ và tên *</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-person"></i>
                            <input
                                type="text"
                                id="profileName"
                                value="<?= htmlspecialchars(current_user()['name'] ?? '') ?>"
                                placeholder="Nhập họ và tên"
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
                        <label for="profilePhone">Số điện thoại</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-telephone"></i>
                            <input
                                type="tel"
                                id="profilePhone"
                                value="<?= htmlspecialchars(current_user()['phone'] ?? '') ?>"
                                placeholder="Nhập số điện thoại"
                            >
                        </div>
                    </div>
                </div>

                <div class="uni-profile-section-title">Đổi mật khẩu (để trống nếu giữ nguyên)</div>
                <div class="uni-profile-grid">
                    <div class="uni-profile-field">
                        <label for="profilePassword">Mật khẩu mới</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-key"></i>
                            <input
                                type="password"
                                id="profilePassword"
                                minlength="6"
                                placeholder="Tối thiểu 6 ký tự"
                            >
                            <i class="bi bi-eye uni-profile-pass-toggle" data-toggle-input="profilePassword"></i>
                        </div>
                    </div>

                    <div class="uni-profile-field">
                        <label for="profileConfirmPassword">Xác nhận mật khẩu mới</label>
                        <div class="uni-profile-input-wrap">
                            <i class="bi bi-shield-lock"></i>
                            <input
                                type="password"
                                id="profileConfirmPassword"
                                minlength="6"
                                placeholder="Nhập lại mật khẩu mới"
                            >
                            <i class="bi bi-eye uni-profile-pass-toggle" data-toggle-input="profileConfirmPassword"></i>
                        </div>
                    </div>
                </div>

                <div class="uni-profile-actions">
                    <button type="button" class="uni-profile-cancel js-close-profile">Đóng</button>
                    <button type="submit" class="uni-profile-save" id="saveProfileBtn">
                        <i class="bi bi-check2-circle me-1"></i> Lưu hồ sơ
                    </button>
                </div>
            </form>
        </div>

        <!-- TAB 2: MULTI-ADDRESS BOOK -->
        <div class="uni-profile-panel" id="profilePanel-addresses">
            <div class="uni-addr-toolbar">
                <p>Lưu nhiều địa chỉ, chỉ <strong>1 địa chỉ</strong> được chọn làm mặc định.</p>
                <button type="button" class="uni-btn-add-addr" id="openAddAddrFormBtn">
                    <i class="bi bi-plus-lg"></i> Thêm địa chỉ
                </button>
            </div>

            <!-- INLINE ADD / EDIT ADDRESS FORM -->
            <div class="uni-addr-form-box" id="addrFormBox" hidden>
                <h4 class="uni-addr-form-title" id="addrFormTitle">Thêm địa chỉ mới</h4>
                <form id="customerAddrForm">
                    <input type="hidden" id="editAddrId">
                    <div class="uni-profile-grid">
                        <div class="uni-profile-field">
                            <label for="addrRecipientName">Người nhận *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-person"></i>
                                <input type="text" id="addrRecipientName" placeholder="Họ tên người nhận" required>
                            </div>
                        </div>

                        <div class="uni-profile-field">
                            <label for="addrRecipientPhone">SĐT nhận hàng *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-telephone"></i>
                                <input type="tel" id="addrRecipientPhone" placeholder="Số điện thoại" required>
                            </div>
                        </div>

                        <div class="uni-profile-field full">
                            <label for="addrStreet">Số nhà, tên đường *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-geo-alt"></i>
                                <input type="text" id="addrStreet" placeholder="Ví dụ: 123 Nguyễn Trãi" required>
                            </div>
                        </div>

                        <div class="uni-profile-field">
                            <label for="addrWard">Phường / Xã</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-pin-map"></i>
                                <input type="text" id="addrWard" placeholder="Phường / Xã">
                            </div>
                        </div>

                        <div class="uni-profile-field">
                            <label for="addrDistrict">Quận / Huyện *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-map"></i>
                                <input type="text" id="addrDistrict" placeholder="Quận / Huyện" required>
                            </div>
                        </div>

                        <div class="uni-profile-field full">
                            <label for="addrCity">Tỉnh / Thành phố *</label>
                            <div class="uni-profile-input-wrap">
                                <i class="bi bi-buildings"></i>
                                <input type="text" id="addrCity" placeholder="Ví dụ: Hồ Chí Minh" required>
                            </div>
                        </div>
                    </div>

                    <label class="uni-addr-default-check">
                        <input type="checkbox" id="addrIsDefault">
                        <span>Đặt làm địa chỉ mặc định</span>
                    </label>

                    <div class="uni-profile-actions" style="margin-top: 14px;">
                        <button type="button" class="uni-profile-cancel" id="cancelAddrFormBtn">Hủy</button>
                        <button type="submit" class="uni-profile-save" id="saveAddrBtn">
                            <i class="bi bi-save me-1"></i> Lưu địa chỉ
                        </button>
                    </div>
                </form>
            </div>

            <div class="uni-addr-list" id="profileAddrList"></div>

            <div class="uni-profile-actions">
                <button type="button" class="uni-profile-cancel js-close-profile">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const profileModal = document.getElementById('profileModal');
    if (!profileModal) return;

    const openBtns = document.querySelectorAll('.js-open-profile-modal');
    const closeBtn = document.getElementById('closeProfileModal');
    const closeFooterBtns = profileModal.querySelectorAll('.js-close-profile');
    const tabBtns = profileModal.querySelectorAll('.uni-profile-tab-btn');
    const panels = profileModal.querySelectorAll('.uni-profile-panel');

    const profileForm = document.getElementById('customerProfileForm');
    const profileAlert = document.getElementById('profileAlert');
    const saveBtn = document.getElementById('saveProfileBtn');

    const addrListEl = document.getElementById('profileAddrList');
    const addrCountBadge = document.getElementById('profileAddrCountBadge');
    const addrFormBox = document.getElementById('addrFormBox');
    const addrForm = document.getElementById('customerAddrForm');
    const openAddAddrBtn = document.getElementById('openAddAddrFormBtn');
    const cancelAddrFormBtn = document.getElementById('cancelAddrFormBtn');
    const saveAddrBtn = document.getElementById('saveAddrBtn');

    let currentProfile = null;
    let savedAddresses = [];

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[c]));
    }

    function showProfileAlert(type, message) {
        profileAlert.className = 'uni-profile-alert show ' + type;
        profileAlert.textContent = message;
    }

    function clearProfileAlert() {
        profileAlert.className = 'uni-profile-alert';
        profileAlert.textContent = '';
    }

    function switchProfileTab(tabName) {
        clearProfileAlert();
        tabBtns.forEach(btn => {
            btn.classList.toggle('active', btn.dataset.profileTab === tabName);
        });
        panels.forEach(panel => {
            panel.classList.toggle('active', panel.id === 'profilePanel-' + tabName);
        });
    }

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => switchProfileTab(btn.dataset.profileTab));
    });

    function notifyProfileChanged() {
        const defaultAddress = savedAddresses.find(a => Number(a.is_default) === 1) || savedAddresses[0] || null;
        window.dispatchEvent(new CustomEvent('uniProfileUpdated', {
            detail: {
                profile: currentProfile,
                addresses: savedAddresses,
                default_address: defaultAddress
            }
        }));
    }

    function renderAddressList() {
        addrCountBadge.textContent = savedAddresses.length;

        if (!savedAddresses.length) {
            addrListEl.innerHTML = `
                <div class="uni-addr-empty">
                    <i class="bi bi-geo-alt" style="font-size: 24px; color: #005da7; display: block; margin-bottom: 6px;"></i>
                    Bạn chưa có địa chỉ nào trong sổ địa chỉ.<br>
                    Bấm <strong>+ Thêm địa chỉ</strong> để lưu địa chỉ nhận hàng mặc định.
                </div>
            `;
            return;
        }

        addrListEl.innerHTML = savedAddresses.map(addr => {
            const isDefault = Number(addr.is_default) === 1;
            const fullAddress = [
                addr.street_address,
                addr.ward,
                addr.district,
                addr.city
            ].filter(Boolean).map(escapeHTML).join(', ');

            return `
                <div class="uni-addr-card ${isDefault ? 'is-default' : ''}">
                    <div class="uni-addr-card-top">
                        <div class="uni-addr-recipient">
                            <strong>${escapeHTML(addr.recipient_name || currentProfile?.name || '')}</strong>
                            ${addr.recipient_phone ? `<span class="uni-addr-phone">| ${escapeHTML(addr.recipient_phone)}</span>` : ''}
                        </div>
                        ${isDefault ? `
                            <span class="uni-addr-default-badge">
                                <i class="bi bi-check-circle-fill"></i> Mặc định
                            </span>
                        ` : ''}
                    </div>
                    <p class="uni-addr-text">${fullAddress}</p>
                    <div class="uni-addr-card-actions">
                        ${!isDefault ? `
                            <button type="button" class="uni-btn-set-default" data-set-default="${Number(addr.address_id)}">
                                Đặt làm mặc định
                            </button>
                        ` : `<span style="font-size:12px;color:#005da7;font-weight:600;">Địa chỉ giao hàng chính</span>`}
                        <div class="uni-addr-action-group">
                            <button type="button" class="uni-addr-mini-btn" data-edit-addr="${Number(addr.address_id)}">
                                <i class="bi bi-pencil"></i> Sửa
                            </button>
                            <button type="button" class="uni-addr-mini-btn danger" data-delete-addr="${Number(addr.address_id)}">
                                <i class="bi bi-trash"></i> Xóa
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function openAddrForm(addr = null) {
        clearProfileAlert();
        addrForm.reset();

        document.getElementById('editAddrId').value = addr ? addr.address_id : '';
        document.getElementById('addrFormTitle').textContent = addr ? 'Chỉnh sửa địa chỉ' : 'Thêm địa chỉ mới';

        document.getElementById('addrRecipientName').value =
            addr?.recipient_name || currentProfile?.name || document.getElementById('profileName').value || '';
        document.getElementById('addrRecipientPhone').value =
            addr?.recipient_phone || currentProfile?.phone || document.getElementById('profilePhone').value || '';
        document.getElementById('addrStreet').value = addr?.street_address || '';
        document.getElementById('addrWard').value = addr?.ward || '';
        document.getElementById('addrDistrict').value = addr?.district || '';
        document.getElementById('addrCity').value = addr?.city || '';

        const defaultCheck = document.getElementById('addrIsDefault');
        if (addr) {
            defaultCheck.checked = Number(addr.is_default) === 1;
            defaultCheck.disabled = Number(addr.is_default) === 1;
        } else {
            defaultCheck.checked = savedAddresses.length === 0;
            defaultCheck.disabled = savedAddresses.length === 0;
        }

        addrFormBox.hidden = false;
    }

    function closeAddrForm() {
        addrFormBox.hidden = true;
        addrForm.reset();
    }

    openAddAddrBtn.addEventListener('click', () => openAddrForm(null));
    cancelAddrFormBtn.addEventListener('click', closeAddrForm);

    async function loadCustomerProfile() {
        clearProfileAlert();
        closeAddrForm();
        document.getElementById('profilePassword').value = '';
        document.getElementById('profileConfirmPassword').value = '';

        try {
            const response = await fetch('api/users.php?action=profile');
            const result = await response.json();

            if (!response.ok || !result.success || !result.profile) {
                throw new Error(result.message || 'Không thể tải thông tin tài khoản.');
            }

            currentProfile = result.profile;
            savedAddresses = Array.isArray(result.addresses) ? result.addresses : [];

            document.getElementById('profileAccount').value = currentProfile.account || '';
            document.getElementById('profileName').value = currentProfile.name || '';
            document.getElementById('profileEmail').value = currentProfile.email || '';
            document.getElementById('profilePhone').value = currentProfile.phone || '';
            document.getElementById('profileLoyaltyPoints').textContent = Number(currentProfile.loyalty_points || 0);

            renderAddressList();
        } catch (error) {
            showProfileAlert('error', error.message);
        }
    }

    function openProfileModal(e, initialTab = 'info') {
        if (e) e.preventDefault();
        switchProfileTab(initialTab);
        profileModal.classList.add('active');
        loadCustomerProfile();
    }

    window.openUniProfileModal = function (tab = 'info') {
        openProfileModal(null, tab);
    };

    function closeProfileModal() {
        profileModal.classList.remove('active');
    }

    openBtns.forEach(btn => btn.addEventListener('click', e => openProfileModal(e, 'info')));
    closeBtn.addEventListener('click', closeProfileModal);
    closeFooterBtns.forEach(btn => btn.addEventListener('click', closeProfileModal));

    profileModal.addEventListener('click', e => {
        if (e.target === profileModal) closeProfileModal();
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && profileModal.classList.contains('active')) {
            closeProfileModal();
        }
    });

    profileModal.querySelectorAll('.uni-profile-pass-toggle').forEach(icon => {
        icon.addEventListener('click', () => {
            const input = document.getElementById(icon.dataset.toggleInput);
            if (!input) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            icon.classList.toggle('bi-eye', !isPassword);
            icon.classList.toggle('bi-eye-slash', isPassword);
        });
    });

    // Lưu thông tin cơ bản & mật khẩu
    profileForm.addEventListener('submit', async e => {
        e.preventDefault();
        clearProfileAlert();

        const password = document.getElementById('profilePassword').value;
        const confirmPassword = document.getElementById('profileConfirmPassword').value;

        if (password !== '' || confirmPassword !== '') {
            if (password.length < 6) {
                showProfileAlert('error', 'Mật khẩu mới phải có tối thiểu 6 ký tự.');
                return;
            }
            if (password !== confirmPassword) {
                showProfileAlert('error', 'Mật khẩu xác nhận không khớp.');
                return;
            }
        }

        const payload = {
            name: document.getElementById('profileName').value.trim(),
            email: document.getElementById('profileEmail').value.trim(),
            phone: document.getElementById('profilePhone').value.trim(),
            password,
            confirm_password: confirmPassword
        };

        saveBtn.disabled = true;

        try {
            const response = await fetch('api/users.php?action=profile', {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Cập nhật thất bại.');
            }

            currentProfile = result.profile || currentProfile;
            if (Array.isArray(result.addresses)) {
                savedAddresses = result.addresses;
            }

            const headerNameEl = document.getElementById('headerUserDisplayName');
            if (headerNameEl && currentProfile?.name) {
                headerNameEl.textContent = currentProfile.name;
            }

            document.getElementById('profilePassword').value = '';
            document.getElementById('profileConfirmPassword').value = '';
            showProfileAlert('success', result.message || 'Cập nhật thông tin cá nhân thành công!');
            notifyProfileChanged();
        } catch (error) {
            showProfileAlert('error', error.message);
        } finally {
            saveBtn.disabled = false;
        }
    });

    // Lưu địa chỉ mới / cập nhật địa chỉ
    addrForm.addEventListener('submit', async e => {
        e.preventDefault();
        clearProfileAlert();

        const editId = Number(document.getElementById('editAddrId').value || 0);
        const payload = {
            recipient_name: document.getElementById('addrRecipientName').value.trim(),
            recipient_phone: document.getElementById('addrRecipientPhone').value.trim(),
            street_address: document.getElementById('addrStreet').value.trim(),
            ward: document.getElementById('addrWard').value.trim(),
            district: document.getElementById('addrDistrict').value.trim(),
            city: document.getElementById('addrCity').value.trim(),
            is_default: document.getElementById('addrIsDefault').checked ? 1 : 0
        };

        if (editId > 0) {
            payload.address_id = editId;
        }

        saveAddrBtn.disabled = true;

        try {
            const response = await fetch('api/users.php?action=addresses', {
                method: editId > 0 ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Không thể lưu địa chỉ.');
            }

            savedAddresses = Array.isArray(result.addresses) ? result.addresses : [];
            closeAddrForm();
            renderAddressList();
            showProfileAlert('success', result.message || 'Đã lưu địa chỉ thành công!');
            notifyProfileChanged();
        } catch (error) {
            showProfileAlert('error', error.message);
        } finally {
            saveAddrBtn.disabled = false;
        }
    });

    // Các nút Đặt làm mặc định / Sửa / Xóa địa chỉ
    addrListEl.addEventListener('click', async e => {
        const setDefaultBtn = e.target.closest('[data-set-default]');
        const editBtn = e.target.closest('[data-edit-addr]');
        const delBtn = e.target.closest('[data-delete-addr]');

        if (setDefaultBtn) {
            const addressId = Number(setDefaultBtn.dataset.setDefault);
            clearProfileAlert();
            try {
                const response = await fetch('api/users.php?action=addresses', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ address_id: addressId, set_default_only: true })
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Không thể đổi địa chỉ mặc định.');
                }
                savedAddresses = Array.isArray(result.addresses) ? result.addresses : [];
                renderAddressList();
                showProfileAlert('success', 'Đã đổi địa chỉ mặc định!');
                notifyProfileChanged();
            } catch (error) {
                showProfileAlert('error', error.message);
            }
        }

        if (editBtn) {
            const addressId = Number(editBtn.dataset.editAddr);
            const target = savedAddresses.find(a => Number(a.address_id) === addressId);
            if (target) openAddrForm(target);
        }

        if (delBtn) {
            const addressId = Number(delBtn.dataset.deleteAddr);
            if (!confirm('Bạn có chắc muốn xóa địa chỉ này khỏi sổ địa chỉ?')) return;

            clearProfileAlert();
            try {
                const response = await fetch('api/users.php?action=addresses', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ address_id: addressId })
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Không thể xóa địa chỉ.');
                }
                savedAddresses = Array.isArray(result.addresses) ? result.addresses : [];
                renderAddressList();
                showProfileAlert('success', 'Đã xóa địa chỉ!');
                notifyProfileChanged();
            } catch (error) {
                showProfileAlert('error', error.message);
            }
        }
    });
});
</script>
<?php endif; ?>
