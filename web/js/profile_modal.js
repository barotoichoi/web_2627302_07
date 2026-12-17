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

    const toggleRedeemBoxBtn = document.getElementById('toggleRedeemBoxBtn');
    const closeRedeemBoxBtn = document.getElementById('closeRedeemBoxBtn');
    const redeemBox = document.getElementById('profileRedeemBox');
    const redeemListEl = document.getElementById('profileRedeemList');
    const ownedCountPill = document.getElementById('profileOwnedCountPill');
    const pointsEl = document.getElementById('profileLoyaltyPoints');

    let currentProfile = null;
    let savedAddresses = [];
    let redeemablePromotions = [];
    let ownedPromotions = [];
    let currentLoyaltyPoints = 0;

    function formatVnd(amount) {
        return Math.round(Number(amount || 0)).toLocaleString('en-US') + ' VNĐ';
    }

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

    function renderRedeemablePromotions() {
        if (!redeemListEl) return;

        if (pointsEl) {
            pointsEl.textContent = currentLoyaltyPoints;
        }
        if (ownedCountPill) {
            ownedCountPill.textContent = `Đang sở hữu: ${ownedPromotions.length} mã`;
        }

        if (!redeemablePromotions.length) {
            redeemListEl.innerHTML = `
                <div class="uni-redeem-empty">
                    Hiện chưa có chương trình khuyến mãi nào đang hoạt động để đổi điểm.
                </div>
            `;
            return;
        }

        redeemListEl.innerHTML = redeemablePromotions.map(promo => {
            const cost = Math.max(1, Number(promo.points_cost || 1));
            const canAfford = currentLoyaltyPoints >= cost;
            const ownedCount = Number(promo.owned_count || 0);
            const isPercent = String(promo.discount_type) === 'percent';
            const discountText = isPercent
                ? `Giảm ${Number(promo.discount_value)}%` + (promo.max_discount ? ` (tối đa ${formatVnd(promo.max_discount)})` : '')
                : `Giảm ${formatVnd(promo.discount_value)}`;
            const minOrderText = Number(promo.min_order_amount) > 0
                ? `Đơn từ ${formatVnd(promo.min_order_amount)}`
                : 'Không giới hạn đơn tối thiểu';

            return `
                <div class="uni-redeem-item">
                    <div class="uni-redeem-item-info">
                        <div class="uni-redeem-code-row">
                            <span class="uni-redeem-code-tag">${escapeHTML(promo.promotion_code)}</span>
                            ${ownedCount > 0 ? `<span class="uni-redeem-owned-tag"><i class="bi bi-check2-circle"></i> Đang có &times;${ownedCount}</span>` : ''}
                        </div>
                        <strong>${escapeHTML(promo.promotion_name)}</strong>
                        <small>${escapeHTML(discountText)} &middot; ${escapeHTML(minOrderText)} &middot; HSD: ${escapeHTML(promo.end_date)}</small>
                    </div>
                    <button
                        type="button"
                        class="uni-redeem-action-btn"
                        data-redeem-promo="${Number(promo.promotion_id)}"
                        ${canAfford ? '' : 'disabled'}
                        title="${canAfford ? `Đổi mã này với ${cost} điểm` : `Cần thêm ${cost - currentLoyaltyPoints} điểm`}"
                    >
                        <i class="bi bi-coin"></i>
                        ${canAfford ? `Đổi ${cost} pts` : `${cost} pts`}
                    </button>
                </div>
            `;
        }).join('');
    }

    async function loadRedeemablePromotions() {
        if (!redeemListEl) return;
        try {
            const res = await fetch('api/promotions.php?action=redeemable');
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Không thể tải danh sách khuyến mãi.');
            }
            currentLoyaltyPoints = Math.max(0, Number(data.loyalty_points ?? currentLoyaltyPoints));
            redeemablePromotions = Array.isArray(data.promotions) ? data.promotions : [];
            ownedPromotions = Array.isArray(data.owned_promotions) ? data.owned_promotions : [];
            renderRedeemablePromotions();
        } catch (err) {
            redeemListEl.innerHTML = `<div class="uni-redeem-empty">${escapeHTML(err.message)}</div>`;
        }
    }

    function setRedeemBoxOpen(isOpen) {
        if (!redeemBox || !toggleRedeemBoxBtn) return;
        redeemBox.hidden = !isOpen;
        toggleRedeemBoxBtn.classList.toggle('active', isOpen);
        if (isOpen) {
            loadRedeemablePromotions();
        }
    }

    toggleRedeemBoxBtn?.addEventListener('click', () => {
        setRedeemBoxOpen(Boolean(redeemBox?.hidden));
    });

    closeRedeemBoxBtn?.addEventListener('click', () => {
        setRedeemBoxOpen(false);
    });

    redeemListEl?.addEventListener('click', async e => {
        const btn = e.target.closest('[data-redeem-promo]');
        if (!btn || btn.disabled) return;

        const promotionId = Number(btn.dataset.redeemPromo);
        if (promotionId <= 0) return;

        clearProfileAlert();
        btn.disabled = true;

        try {
            const res = await fetch('api/promotions.php?action=redeem', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ promotion_id: promotionId })
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Không thể đổi điểm.');
            }

            currentLoyaltyPoints = Math.max(0, Number(data.loyalty_points ?? 0));
            if (currentProfile) {
                currentProfile.loyalty_points = currentLoyaltyPoints;
            }
            redeemablePromotions = Array.isArray(data.promotions) ? data.promotions : redeemablePromotions;
            ownedPromotions = Array.isArray(data.owned_promotions) ? data.owned_promotions : ownedPromotions;

            renderRedeemablePromotions();
            showProfileAlert('success', data.message || 'Đổi điểm lấy mã khuyến mãi thành công!');

            window.dispatchEvent(new CustomEvent('uniPromotionsUpdated', {
                detail: {
                    loyalty_points: currentLoyaltyPoints,
                    owned_promotions: ownedPromotions
                }
            }));
        } catch (err) {
            showProfileAlert('error', err.message);
            renderRedeemablePromotions();
        }
    });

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
            currentLoyaltyPoints = Math.max(0, Number(currentProfile.loyalty_points || 0));

            document.getElementById('profileAccount').value = currentProfile.account || '';
            document.getElementById('profileName').value = currentProfile.name || '';
            document.getElementById('profileEmail').value = currentProfile.email || '';
            document.getElementById('profilePhone').value = currentProfile.phone || '';
            document.getElementById('profileLoyaltyPoints').textContent = currentLoyaltyPoints;

            renderAddressList();
            if (redeemBox && !redeemBox.hidden) {
                loadRedeemablePromotions();
            }
        } catch (error) {
            showProfileAlert('error', error.message);
        }
    }

    function openProfileModal(e, initialTab = 'info') {
        if (e) e.preventDefault();
        const openRedeem = initialTab === 'redeem';
        switchProfileTab(openRedeem ? 'info' : initialTab);
        setRedeemBoxOpen(openRedeem);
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
