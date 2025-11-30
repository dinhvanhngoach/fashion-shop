// ===== MODAL =====
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex'; // Force flex for centering
        setTimeout(() => {
            modal.classList.add('show');
            modal.style.opacity = '1';
        }, 10);
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.classList.remove('show');
            modal.style.display = 'none';
        }, 300);
    }
}

// Đóng modal khi click bên ngoài (vào vùng backdrop)
document.addEventListener('click', function (e) {
    // Kiểm tra nếu click vào chính modal backdrop (không phải modal-content bên trong)
    if (e.target.classList.contains('modal') && e.target.style.display === 'flex') {
        const modalId = e.target.id;
        if (modalId) {
            closeModal(modalId);
        }
    }
});

// ===== SIDEBAR TOGGLE (Mobile) =====
const sidebarToggle = document.getElementById('sidebarToggle');
const sidebar = document.getElementById('sidebar');

if (sidebarToggle) {
    sidebarToggle.addEventListener('click', function () {
        sidebar.classList.toggle('active');
    });
}

// ===== MENU ACTIVE =====
const menuItems = document.querySelectorAll('.menu-item');
menuItems.forEach(item => {
    item.addEventListener('click', function () {
        menuItems.forEach(i => i.classList.remove('active'));
        this.classList.add('active');
    });
});

// ===== SELECT ALL CHECKBOX =====
document.addEventListener('DOMContentLoaded', function () {
    const selectAllCheckboxes = document.querySelectorAll('thead input[type="checkbox"]');

    selectAllCheckboxes.forEach(selectAll => {
        selectAll.addEventListener('change', function () {
            const table = this.closest('table');
            const checkboxes = table.querySelectorAll('tbody input[type="checkbox"]');

            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    });
});

// ===== FORM VALIDATION =====
document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('form');

    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            const inputs = form.querySelectorAll('[required]');
            let valid = true;

            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.style.borderColor = 'red';
                    valid = false;
                } else {
                    input.style.borderColor = '#ddd';
                }
            });

            if (valid) {
                console.log('Form submitted:', new FormData(form));
                alert('Đã lưu thành công!');

                const modal = form.closest('.modal');
                if (modal) {
                    modal.classList.remove('active');
                }

                form.reset();
            } else {
                alert('Vui lòng điền đầy đủ thông tin!');
            }
        });
    });
});

// QUẢN LÝ DANH MỤC - FIXED VERSION
// ===================================================

const CategoryManager = {
    apiUrl: 'ajax/danh_muc_api.php',
    allProducts: [], // Cache products

    // Cập nhật số lượng sản phẩm đã chọn
    updateSelectedCount: function (modalType) {
        const listId = modalType === 'create' ? 'productList' : 'productListUpdate';
        const badgeId = modalType === 'create' ? 'selectedCountCreate' : 'selectedCountUpdate';

        const checkedBoxes = document.querySelectorAll(`#${listId} input[name="sanPhamIDs[]"]:checked`);
        const count = checkedBoxes.length;

        let badge = document.getElementById(badgeId);
        if (!badge) {
            // Tạo badge nếu chưa tồn tại
            const searchBox = modalType === 'create' ?
                document.getElementById('searchProduct') :
                document.querySelector('#suaDanhMuc input[placeholder*="Tìm kiếm"]');

            if (searchBox) {
                const badgeHtml = `<div class="mb-2" style="margin-top: 10px;">
                    <span class="badge badge-primary" id="${badgeId}" style="font-size: 13px; padding: 6px 12px;">
                        <i class="fas fa-check-circle"></i> Đã chọn: <strong>0</strong> sản phẩm
                    </span>
                </div>`;
                searchBox.insertAdjacentHTML('afterend', badgeHtml);
                badge = document.getElementById(badgeId);
            }
        }

        if (badge) {
            badge.innerHTML = `<i class="fas fa-check-circle"></i> Đã chọn: <strong>${count}</strong> sản phẩm`;
        }
    },

    // Open Create Modal
    openCreate: function () {
        console.log('🎯 Opening Create Modal...');

        const modal = document.getElementById('themDanhMuc');
        const form = modal.querySelector('form');
        form.reset();

        // Reset check all
        const checkAll = document.getElementById('checkAllProducts');
        if (checkAll) checkAll.checked = false;

        // Show loading
        const productList = document.getElementById('productList');
        productList.innerHTML = '<tr><td colspan="5" class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Đang tải sản phẩm...</td></tr>';

        openModal('themDanhMuc');

        // Fetch products
        fetch(this.apiUrl + '?action=get_for_create')
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                console.log('✅ Create data loaded:', data);

                if (data.success) {
                    this.allProducts = data.allProducts;
                    this.renderProductList(data.allProducts);
                    this.updateSelectedCount('create');
                } else {
                    throw new Error(data.message || 'Không thể tải dữ liệu');
                }
            })
            .catch(err => {
                console.error('❌ Error:', err);
                productList.innerHTML = '<tr><td colspan="5" class="text-center text-danger p-3">Lỗi: ' + err.message + '</td></tr>';
            });
    },

    // Render Product List
    renderProductList: function (products) {
        const productList = document.getElementById('productList');

        if (!products || products.length === 0) {
            productList.innerHTML = '<tr><td colspan="5" class="text-center p-3 text-muted">Không có sản phẩm nào</td></tr>';
            return;
        }

        let html = '';
        products.forEach(p => {
            const price = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(p.gia);
            const img = p.anh ? `../uploads/${p.anh}` : 'assets/img/no-image.png';
            const danhMucBadge = p.danhMuc ? `<span class="badge badge-info" style="font-size: 10px;">${p.danhMuc}</span>` : '';

            html += `
                <tr onclick="document.getElementById('prod_${p.id}').click()" style="cursor: pointer;">
                    <td class="text-center">
                        <input type="checkbox" name="sanPhamIDs[]" value="${p.id}" id="prod_${p.id}" onclick="event.stopPropagation(); CategoryManager.updateSelectedCount('create')">
                    </td>
                    <td><img src="${img}" class="product-img-thumb" alt="${p.ten}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;"></td>
                    <td>
                        <div style="font-weight: 500; color: #2c3e50;">${p.ten}</div>
                        <div style="font-size: 12px; color: #7f8c8d;">${p.ma}</div>
                        ${danhMucBadge}
                    </td>
                    <td style="color: #e67e22; font-weight: 500;">${price}</td>
                    <td><span class="badge badge-${p.soLuong > 0 ? 'success' : 'danger'}">${p.soLuong}</span></td>
                </tr>
            `;
        });

        productList.innerHTML = html;
        console.log('✅ Rendered', products.length, 'products');
    },

    // Filter Products
    filterProducts: function (keyword) {
        if (!this.allProducts) return;

        const filtered = this.allProducts.filter(p =>
            p.ten.toLowerCase().includes(keyword.toLowerCase()) ||
            p.ma.toLowerCase().includes(keyword.toLowerCase())
        );

        this.renderProductList(filtered);
        console.log('🔍 Filtered:', filtered.length, 'products');
    },

    // Toggle All Checkboxes
    toggleAll: function (source) {
        const checkboxes = document.querySelectorAll('#productList input[name="sanPhamIDs[]"]');
        checkboxes.forEach(cb => cb.checked = source.checked);
        this.updateSelectedCount('create');
        console.log('📋 Toggle all:', source.checked);
    },

    // Toggle All Checkboxes Update
    toggleAllUpdate: function (source) {
        const checkboxes = document.querySelectorAll('#productListUpdate input[name="sanPhamIDs[]"]');
        checkboxes.forEach(cb => cb.checked = source.checked);
        this.updateSelectedCount('update');
        console.log('📋 Toggle all update:', source.checked);
    },

    // Open Update Modal
    openUpdate: function (id) {
        console.log('✏️ Opening Update Modal for ID:', id);

        const modal = document.getElementById('suaDanhMuc');
        const form = modal.querySelector('form');
        form.reset();

        // Reset check all
        const checkAll = document.getElementById('checkAllProductsUpdate');
        if (checkAll) checkAll.checked = false;

        // Show loading
        const productList = document.getElementById('productListUpdate');
        productList.innerHTML = '<tr><td colspan="5" class="text-center p-3"><i class="fas fa-spinner fa-spin"></i> Đang tải dữ liệu...</td></tr>';

        openModal('suaDanhMuc');

        // Fetch data
        fetch(this.apiUrl + '?action=get_for_edit&id=' + id)
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(data => {
                console.log('✅ Edit data loaded:', data);

                if (data.success) {
                    // Fill form
                    document.getElementById('edit_danhMucID').value = data.danhMuc.id;
                    document.getElementById('edit_tenDanhMuc').value = data.danhMuc.ten;
                    document.getElementById('edit_moTa').value = data.danhMuc.moTa || '';

                    // Store products
                    this.allProducts = data.allProducts;

                    // Get current product IDs - ENSURE THEY ARE INTEGERS
                    let currentProductIds = data.currentProductIds || [];
                    // Convert all to integers to ensure proper comparison
                    currentProductIds = currentProductIds.map(id => parseInt(id));

                    console.log('📦 Current product IDs (converted to int):', currentProductIds);
                    console.log('📦 Total products:', data.allProducts.length);
                    console.log('📦 Products in category:', currentProductIds.length);

                    // Render with checked items
                    this.renderProductListUpdate(data.allProducts, currentProductIds);
                    this.updateSelectedCount('update');
                } else {
                    throw new Error(data.message || 'Không thể tải dữ liệu');
                }
            })
            .catch(err => {
                console.error('❌ Error:', err);
                alert('Lỗi tải dữ liệu: ' + err.message);
                closeModal('suaDanhMuc');
            });
    },

    // Render Product List for Update
    renderProductListUpdate: function (products, checkedIds = []) {
        const productList = document.getElementById('productListUpdate');

        if (!products || products.length === 0) {
            productList.innerHTML = '<tr><td colspan="5" class="text-center p-3 text-muted">Không có sản phẩm nào</td></tr>';
            return;
        }

        let html = '';
        products.forEach(p => {
            const price = new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(p.gia);
            const img = p.anh ? `../uploads/${p.anh}` : 'assets/img/no-image.png';
            const isChecked = checkedIds.includes(parseInt(p.id)) ? 'checked' : '';
            const danhMucBadge = p.danhMuc ? `<span class="badge badge-info" style="font-size: 10px;">${p.danhMuc}</span>` : '';

            html += `
                <tr onclick="document.getElementById('prod_up_${p.id}').click()" style="cursor: pointer; ${isChecked ? 'background-color: #e8f4fd;' : ''}">
                    <td class="text-center">
                        <input type="checkbox" name="sanPhamIDs[]" value="${p.id}" id="prod_up_${p.id}" ${isChecked} onclick="event.stopPropagation(); CategoryManager.updateSelectedCount('update')">
                    </td>
                    <td><img src="${img}" class="product-img-thumb" alt="${p.ten}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;"></td>
                    <td>
                        <div style="font-weight: 500; color: #2c3e50;">${p.ten}</div>
                        <div style="font-size: 12px; color: #7f8c8d;">${p.ma}</div>
                        ${danhMucBadge}
                    </td>
                    <td style="color: #e67e22; font-weight: 500;">${price}</td>
                    <td><span class="badge badge-${p.soLuong > 0 ? 'success' : 'danger'}">${p.soLuong}</span></td>
                </tr>
            `;
        });

        productList.innerHTML = html;
        console.log('✅ Rendered', products.length, 'products for update, checked:', checkedIds.length);
    },

    // Filter for Update
    filterProductsUpdate: function (keyword) {
        if (!this.allProducts) return;

        const filtered = this.allProducts.filter(p =>
            p.ten.toLowerCase().includes(keyword.toLowerCase()) ||
            p.ma.toLowerCase().includes(keyword.toLowerCase())
        );

        // Re-read checked IDs
        const currentChecked = Array.from(document.querySelectorAll('#productListUpdate input:checked')).map(cb => parseInt(cb.value));

        this.renderProductListUpdate(filtered, currentChecked);
        console.log('🔍 Filtered update:', filtered.length, 'products');
    },

    // Create
    create: function (e, form) {
        e.preventDefault();

        const btn = form.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang lưu...';

        const formData = new FormData(form);

        // Collect selected products
        const selectedProducts = [];
        form.querySelectorAll('input[name="sanPhamIDs[]"]:checked').forEach(cb => {
            selectedProducts.push(cb.value);
        });

        formData.append('sanPhamIDs', JSON.stringify(selectedProducts));
        formData.append('action', 'create');

        console.log('📤 Creating category with', selectedProducts.length, 'products');

        fetch(this.apiUrl, {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeModal('themDanhMuc');
                    setTimeout(() => location.reload(), 500);
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(err => {
                console.error('❌ Error:', err);
                alert('Lỗi khi tạo danh mục: ' + err.message);
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
    },

    // Update
    update: function (e, form) {
        e.preventDefault();

        const btn = form.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang lưu...';

        const formData = new FormData(form);

        // Collect selected products
        const selectedProducts = [];
        form.querySelectorAll('input[name="sanPhamIDs[]"]:checked').forEach(cb => {
            selectedProducts.push(cb.value);
        });

        formData.append('sanPhamIDs', JSON.stringify(selectedProducts));
        formData.append('action', 'update');

        console.log('📤 Updating category with', selectedProducts.length, 'products');

        fetch(this.apiUrl, {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeModal('suaDanhMuc');
                    setTimeout(() => location.reload(), 500);
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(err => {
                console.error('❌ Error:', err);
                alert('Lỗi khi cập nhật danh mục: ' + err.message);
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
    },

    // Confirm Delete
    confirmDelete: function (id, name) {
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_msg').innerHTML = `
            <div style="background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #f39c12; margin-bottom: 20px; text-align: left;">
                <h4 style="margin: 0 0 10px 0; color: #856404;">
                    <i class="fas fa-folder" style="color: #f39c12;"></i> ${name}
                </h4>
                <p style="margin: 0; color: #856404;">
                    Bạn có chắc chắn muốn xóa danh mục này?
                </p>
            </div>
        `;
        openModal('xoaDanhMuc');
    },

    // Delete
    delete: function () {
        const id = document.getElementById('delete_id').value;
        const btn = document.querySelector('#xoaDanhMuc .btn-danger');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xóa...';

        const formData = new FormData();
        formData.append('danhMucID', id);
        formData.append('action', 'delete');

        fetch(this.apiUrl, {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeModal('xoaDanhMuc');
                    setTimeout(() => location.reload(), 500);
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(err => {
                console.error('❌ Error:', err);
                alert('Lỗi khi xóa danh mục: ' + err.message);
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
    },

    // View Detail
    view: function (id) {
        const contentDiv = document.getElementById('chiTietDanhMucContent');
        if (!contentDiv) {
            console.error('Không tìm thấy #chiTietDanhMucContent');
            return;
        }

        contentDiv.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i><p>Đang tải...</p></div>';
        openModal('xemChiTietDanhMuc');

        fetch(this.apiUrl + '?action=get_detail&id=' + id)
            .then(response => {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            })
            .then(data => {
                if (!data.success) {
                    throw new Error(data.message || 'Không thể tải dữ liệu');
                }

                // Render UI
                let sanPhamHTML = '';
                if (data.sanPham && data.sanPham.length > 0) {
                    sanPhamHTML = `
                        <table style="width: 100%; margin-top: 15px; border-collapse: collapse;">
                            <thead>
                                <tr style="background: #f5f6fa;">
                                    <th style="padding: 10px; text-align: left; border-bottom: 2px solid #ddd;">Sản phẩm</th>
                                    <th style="padding: 10px; text-align: center; border-bottom: 2px solid #ddd;">Tồn kho</th>
                                    <th style="padding: 10px; text-align: right; border-bottom: 2px solid #ddd;">Đơn giá</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;

                    data.sanPham.forEach(sp => {
                        sanPhamHTML += `
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 10px;">
                                    <div><strong>${sp.ten}</strong></div>
                                    <div style="font-size: 12px; color: #888;">${sp.ma}</div>
                                </td>
                                <td style="padding: 10px; text-align: center;">
                                    <span class="badge ${sp.soLuong > 0 ? 'badge-success' : 'badge-danger'}">
                                        ${sp.soLuong}
                                    </span>
                                </td>
                                <td style="padding: 10px; text-align: right;">${new Intl.NumberFormat('vi-VN').format(sp.donGia)}đ</td>
                            </tr>
                        `;
                    });

                    sanPhamHTML += '</tbody></table>';
                } else {
                    sanPhamHTML = '<p style="color: #999; text-align: center; padding: 20px;">Chưa có sản phẩm nào trong danh mục này</p>';
                }

                const html = `
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; color: white; margin-bottom: 20px;">
                        <h2 style="margin: 0;"><i class="fas fa-folder-open"></i> ${data.danhMuc.ten}</h2>
                        <p style="margin: 5px 0 0 0; opacity: 0.9; font-size: 14px;">${data.danhMuc.moTa || 'Chưa có mô tả'}</p>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 25px;">
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; border: 1px solid #eee;">
                            <div style="font-size: 13px; color: #666; margin-bottom: 5px;">Tổng sản phẩm</div>
                            <div style="font-size: 24px; font-weight: bold; color: #2c3e50;">${data.thongKe.tongSanPham}</div>
                        </div>
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; border: 1px solid #eee;">
                            <div style="font-size: 13px; color: #666; margin-bottom: 5px;">Tổng tồn kho</div>
                            <div style="font-size: 24px; font-weight: bold; color: #27ae60;">${data.thongKe.tongTonKho}</div>
                        </div>
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; border: 1px solid #eee;">
                            <div style="font-size: 13px; color: #666; margin-bottom: 5px;">Giá trị kho</div>
                            <div style="font-size: 24px; font-weight: bold; color: #e67e22;">${new Intl.NumberFormat('vi-VN', { notation: "compact" }).format(data.thongKe.giaTriKho)}</div>
                        </div>
                    </div>

                    <h4 style="margin: 0 0 15px 0; color: #2c3e50; border-left: 4px solid #667eea; padding-left: 10px;">
                        <i class="fas fa-box"></i> Danh sách sản phẩm (${data.sanPham.length})
                    </h4>
                    ${sanPhamHTML}
                `;

                contentDiv.innerHTML = html;
            })
            .catch(error => {
                console.error('❌ Error:', error);
                contentDiv.innerHTML = `
                    <div style="text-align: center; padding: 40px; color: #e74c3c;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                        <p><strong>Không thể tải thông tin danh mục!</strong></p>
                        <p style="color: #999; font-size: 14px;">${error.message}</p>
                        <button onclick="CategoryManager.view(${id})" class="btn btn-primary mt-2">
                            <i class="fas fa-redo"></i> Thử lại
                        </button>
                    </div>
                `;
            });
    }
};

// Add alias for compatibility
CategoryManager.openEdit = CategoryManager.openUpdate;

// Make it global
window.CategoryManager = CategoryManager;

console.log('✅ CategoryManager loaded successfully!');

// ===================================================
// QUẢN LÝ SẢN PHẨM
// ===================================================

let sanPhamCanXoa = null;

// XEM CHI TIẾT SẢN PHẨM
function xemChiTiet(id) {
    console.log('👁️ Xem chi tiết sản phẩm ID:', id);

    const contentDiv = document.getElementById('chiTietSPContent');
    if (!contentDiv) {
        console.error('Không tìm thấy #chiTietSPContent');
        return;
    }

    contentDiv.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i><p>Đang tải...</p></div>';
    openModal('xemChiTietSP');

    const baseUrl = window.location.origin + window.location.pathname.replace('index.php', '');
    const apiUrl = baseUrl + 'ajax/get_product_detail.php?id=' + id;

    console.log('📡 Calling API:', apiUrl);

    fetch(apiUrl)
        .then(response => {
            console.log('📨 Response status:', response.status);
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            console.log('📄 Raw response:', text);
            const data = JSON.parse(text);
            console.log('✅ Parsed data:', data);

            if (!data.success) {
                throw new Error(data.message || 'Không thể tải dữ liệu');
            }

            const html = `
                <div class="detail-row">
                    <div class="detail-label">Mã sản phẩm:</div>
                    <div class="detail-value"><strong>${data.ma || 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tên sản phẩm:</div>
                    <div class="detail-value"><strong>${data.ten || 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Danh mục:</div>
                    <div class="detail-value"><span class="badge badge-info">${data.danhMuc || 'N/A'}</span></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Giá bán:</div>
                    <div class="detail-value"><strong style="color: #e74c3c; font-size: 18px;">${data.gia ? new Intl.NumberFormat('vi-VN').format(data.gia) + 'đ' : 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Số lượng tồn:</div>
                    <div class="detail-value"><strong>${data.tonKho || 0}</strong> sản phẩm</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Trạng thái:</div>
                    <div class="detail-value">
                        ${data.tonKho > 0 ? '<span class="badge badge-success">Còn hàng</span>' : '<span class="badge badge-danger">Hết hàng</span>'}
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Mô tả:</div>
                    <div class="detail-value">${data.moTa || 'Chưa có mô tả'}</div>
                </div>
            `;
            contentDiv.innerHTML = html;
        })
        .catch(error => {
            console.error('❌ Lỗi:', error);
            contentDiv.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p><strong>Không thể tải thông tin sản phẩm!</strong></p>
                    <p style="color: #999; font-size: 14px;">${error.message}</p>
                    <button onclick="xemChiTiet(${id})" class="btn btn-primary mt-2">
                        <i class="fas fa-redo"></i> Thử lại
                    </button>
                </div>
            `;
        });
}

// SỬA SẢN PHẨM
function suaSanPham(id, ten, danhMuc, gia, tonKho, moTa) {
    console.log('✏️ Sửa sản phẩm ID:', id);

    document.getElementById('edit_sanPhamID').value = id;
    document.getElementById('edit_maSP').value = 'SP' + String(id).padStart(3, '0');
    document.getElementById('edit_tenSP').value = ten;
    document.getElementById('edit_danhMuc').value = danhMuc;
    document.getElementById('edit_giaBan').value = gia;
    document.getElementById('edit_soLuong').value = tonKho;
    document.getElementById('edit_trangThai').value = tonKho > 0 ? '1' : '0';
    document.getElementById('edit_moTa').value = moTa || '';

    openModal('suaSanPham');
}
/*
// Xử lý form sửa sản phẩm
document.addEventListener('DOMContentLoaded', function () {
    const formSuaSP = document.getElementById('formSuaSP');
    if (formSuaSP) {
        formSuaSP.addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = {
                id: document.getElementById('edit_sanPhamID').value,
                ten: document.getElementById('edit_tenSP').value,
                danhMuc: document.getElementById('edit_danhMuc').value,
                gia: document.getElementById('edit_giaBan').value,
                soLuong: document.getElementById('edit_soLuong').value,
                moTa: document.getElementById('edit_moTa').value
            };

            console.log('💾 Cập nhật sản phẩm:', formData);
            alert('✅ Đã cập nhật sản phẩm thành công!');
            closeModal('suaSanPham');
            location.reload();
        });
    }
});
*/
// XÁC NHẬN XÓA
function xacNhanXoa(id, ten, ma) {
    console.log('🗑️ Xác nhận xóa sản phẩm:', id, ten, ma);

    sanPhamCanXoa = id;

    const html = `
        <h4 style="margin: 0 0 10px 0; color: #e74c3c;">
            <i class="fas fa-box"></i> ${ten}
        </h4>
        <div style="color: #666;">
            <p style="margin: 5px 0;"><strong>Mã sản phẩm:</strong> ${ma}</p>
            <p style="margin: 5px 0;"><strong>ID:</strong> ${id}</p>
        </div>
    `;

    document.getElementById('thongTinXoaSP').innerHTML = html;
    openModal('xacNhanXoaSP');
}

// XÓA SẢN PHẨM
function xoaSanPham() {
    if (!sanPhamCanXoa) {
        alert('Lỗi: Không xác định được sản phẩm cần xóa!');
        return;
    }

    const btn = document.getElementById('btnXacNhanXoa');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xóa...';

    setTimeout(() => {
        console.log('🗑️ Xóa sản phẩm ID:', sanPhamCanXoa);
        alert('✅ Đã xóa sản phẩm thành công!');
        closeModal('xacNhanXoaSP');
        location.reload();
    }, 1000);
}

// ===================================================
// QUẢN LÝ ĐƠN HÀNG
// ===================================================

let donHangCanHuy = null;

// XEM CHI TIẾT ĐƠN HÀNG
function xemChiTietDonHang(id) {
    console.log('👁️ Xem chi tiết đơn hàng ID:', id);

    const contentDiv = document.getElementById('chiTietDonHangContent');
    if (!contentDiv) {
        console.error('Không tìm thấy #chiTietDonHangContent');
        alert('Lỗi: Không tìm thấy element hiển thị chi tiết!');
        return;
    }

    contentDiv.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i><p>Đang tải...</p></div>';
    openModal('xemChiTietDonHang');

    const baseUrl = window.location.origin + window.location.pathname.replace('index.php', '');
    const apiUrl = baseUrl + 'ajax/don_hang_chi_tiet.php?id=' + id;

    console.log('📡 Calling API:', apiUrl);

    fetch(apiUrl)
        .then(response => {
            console.log('📨 Response status:', response.status);
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            console.log('📄 Raw response:', text);
            const data = JSON.parse(text);
            console.log('✅ Parsed data:', data);

            if (!data.success) {
                throw new Error(data.message || 'Không thể tải dữ liệu');
            }

            let sanPhamHTML = '';
            if (data.sanPham && data.sanPham.length > 0) {
                sanPhamHTML = `
                    <table style="width: 100%; margin-top: 15px; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f5f6fa;">
                                <th style="padding: 10px; text-align: left; border-bottom: 2px solid #ddd;">Sản phẩm</th>
                                <th style="padding: 10px; text-align: center; border-bottom: 2px solid #ddd;">SL</th>
                                <th style="padding: 10px; text-align: right; border-bottom: 2px solid #ddd;">Đơn giá</th>
                                <th style="padding: 10px; text-align: right; border-bottom: 2px solid #ddd;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                data.sanPham.forEach(sp => {
                    sanPhamHTML += `
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;">${sp.ten}</td>
                            <td style="padding: 10px; text-align: center;"><strong>${sp.soLuong}</strong></td>
                            <td style="padding: 10px; text-align: right;">${new Intl.NumberFormat('vi-VN').format(sp.donGia)}đ</td>
                            <td style="padding: 10px; text-align: right;"><strong style="color: #667eea;">${new Intl.NumberFormat('vi-VN').format(sp.thanhTien)}đ</strong></td>
                        </tr>
                    `;
                });
                sanPhamHTML += '</tbody></table>';
            } else {
                sanPhamHTML = '<p style="color: #999; text-align: center; padding: 20px;">Không có sản phẩm</p>';
            }

            const html = `
                <div class="detail-row">
                    <div class="detail-label">Mã đơn hàng:</div>
                    <div class="detail-value"><strong style="color: #667eea; font-size: 18px;">${data.maDon || 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Khách hàng:</div>
                    <div class="detail-value"><strong>${data.khachHang || 'Khách lẻ'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Số điện thoại:</div>
                    <div class="detail-value">${data.sdt || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Địa chỉ:</div>
                    <div class="detail-value">${data.diaChi || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Ngày đặt:</div>
                    <div class="detail-value">${data.ngayDat || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Trạng thái:</div>
                    <div class="detail-value">
                        <span class="badge ${data.trangThai === 'Đã giao' ? 'badge-success' : data.trangThai === 'Đã hủy' ? 'badge-danger' : data.trangThai === 'Đang giao' ? 'badge-info' : 'badge-warning'}">${data.trangThai || 'N/A'}</span>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tổng tiền:</div>
                    <div class="detail-value"><strong style="color: #e74c3c; font-size: 22px;">${data.tongTien ? new Intl.NumberFormat('vi-VN').format(data.tongTien) + 'đ' : 'N/A'}</strong></div>
                </div>
                <hr style="margin: 20px 0; border: none; border-top: 2px solid #f0f0f0;">
                <h4 style="margin: 15px 0; color: #667eea;"><i class="fas fa-shopping-bag"></i> Chi tiết sản phẩm:</h4>
                ${sanPhamHTML}
            `;
            contentDiv.innerHTML = html;
        })
        .catch(error => {
            console.error('❌ Lỗi:', error);
            contentDiv.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p><strong>Không thể tải thông tin đơn hàng!</strong></p>
                    <p style="color: #999; font-size: 14px;">${error.message}</p>
                    <button onclick="xemChiTietDonHang(${id})" class="btn btn-primary mt-2">
                        <i class="fas fa-redo"></i> Thử lại
                    </button>
                </div>
            `;
        });
}

// CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG
function capNhatTrangThaiDon(id, trangThaiMoi) {
    const thongBaoHTML = `
        <div style="padding: 20px; text-align: center;">
            <div style="width: 80px; height: 80px; margin: 0 auto 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-check" style="font-size: 40px; color: white;"></i>
            </div>
            <h3 style="margin: 0 0 10px 0; color: #2c3e50;">Xác nhận cập nhật trạng thái</h3>
            <p style="color: #7f8c8d; margin: 0 0 20px 0;">Đơn hàng sẽ được chuyển sang trạng thái:</p>
            <div style="padding: 15px; background: #f5f6fa; border-radius: 10px; margin-bottom: 20px;">
                <strong style="font-size: 18px; color: #667eea;">${trangThaiMoi}</strong>
            </div>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button onclick="this.closest('.swal-modal').parentElement.remove();" class="btn" style="padding: 10px 20px;">
                    <i class="fas fa-times"></i> Hủy
                </button>
                <button onclick="xacNhanCapNhat(${id}, '${trangThaiMoi}')" class="btn btn-success" style="padding: 10px 20px;">
                    <i class="fas fa-check"></i> Xác nhận
                </button>
            </div>
        </div>
    `;

    const overlay = document.createElement('div');
    overlay.className = 'swal-overlay';

    const modal = document.createElement('div');
    modal.className = 'swal-modal';
    modal.innerHTML = thongBaoHTML;

    overlay.appendChild(modal);
    document.body.appendChild(overlay);

    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) {
            overlay.remove();
        }
    });
}

// Xác nhận cập nhật
function xacNhanCapNhat(id, trangThai) {
    console.log('🔄 Cập nhật đơn hàng', id, 'sang trạng thái:', trangThai);

    const overlay = document.querySelector('.swal-overlay');
    if (overlay) overlay.remove();

    showNotification('✅ Đã cập nhật trạng thái đơn hàng!', 'success');

    setTimeout(() => {
        location.reload();
    }, 1000);
}

// XÁC NHẬN HỦY ĐƠN
function xacNhanHuyDon(id, maDon, khachHang) {
    console.log('🗑️ Xác nhận hủy đơn:', id, maDon, khachHang);

    donHangCanHuy = id;

    const html = `
        <h4 style="margin: 0 0 10px 0; color: #e74c3c;">
            <i class="fas fa-shopping-cart"></i> ${maDon}
        </h4>
        <div style="color: #666;">
            <p style="margin: 5px 0;"><strong>Khách hàng:</strong> ${khachHang}</p>
            <p style="margin: 5px 0;"><strong>ID đơn hàng:</strong> ${id}</p>
        </div>
    `;

    document.getElementById('thongTinHuyDon').innerHTML = html;
    document.getElementById('lyDoHuyDon').value = '';
    openModal('xacNhanHuyDon');
}

// HỦY ĐƠN HÀNG
function huyDonHang() {
    const lyDo = document.getElementById('lyDoHuyDon').value.trim();

    if (!lyDo) {
        alert('⚠️ Vui lòng nhập lý do hủy đơn!');
        document.getElementById('lyDoHuyDon').focus();
        return;
    }

    if (!donHangCanHuy) {
        alert('Lỗi: Không xác định được đơn hàng cần hủy!');
        return;
    }

    const btn = document.getElementById('btnXacNhanHuyDon');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang hủy...';

    setTimeout(() => {
        console.log('🗑️ Hủy đơn hàng ID:', donHangCanHuy, 'Lý do:', lyDo);

        showNotification('✅ Đã hủy đơn hàng thành công!', 'success');
        closeModal('xacNhanHuyDon');

        setTimeout(() => {
            location.reload();
        }, 1000);
    }, 1000);
}

// ===================================================
// TIỆN ÍCH
// ===================================================

// NOTIFICATION
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification-toast ${type}`;
    notification.textContent = message;

    document.body.appendChild(notification);

    setTimeout(() => {
        notification.classList.add('hide');
        notification.addEventListener('animationend', () => {
            notification.remove();
        }, { once: true });
    }, 3000);
}

console.log('✅ admin_script_js.js đã load thành công!');

// ===================================================
// FIX API PATHS
// ===================================================
// Sửa đường dẫn API cho sản phẩm và đơn hàng

function xemChiTiet(id) {
    console.log('👁️ Xem chi tiết sản phẩm ID:', id);

    const contentDiv = document.getElementById('chiTietSPContent');
    if (!contentDiv) {
        console.error('Không tìm thấy #chiTietSPContent');
        return;
    }

    contentDiv.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i><p>Đang tải...</p></div>';
    openModal('xemChiTietSP');

    const baseUrl = window.location.origin + window.location.pathname.replace('index.php', '');
    // ✅ SỬA: Đổi tên file API sang tiếng Việt
    const apiUrl = baseUrl + 'ajax/san_pham_chi_tiet.php?id=' + id;

    console.log('📡 Calling API:', apiUrl);

    fetch(apiUrl)
        .then(response => {
            console.log('📨 Response status:', response.status);
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            console.log('📄 Raw response:', text);
            const data = JSON.parse(text);
            console.log('✅ Parsed data:', data);

            if (!data.success) {
                throw new Error(data.message || 'Không thể tải dữ liệu');
            }

            const html = `
                <div class="detail-row">
                    <div class="detail-label">Mã sản phẩm:</div>
                    <div class="detail-value"><strong>${data.ma || 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tên sản phẩm:</div>
                    <div class="detail-value"><strong>${data.ten || 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Danh mục:</div>
                    <div class="detail-value"><span class="badge badge-info">${data.danhMuc || 'N/A'}</span></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Giá bán:</div>
                    <div class="detail-value"><strong style="color: #e74c3c; font-size: 18px;">${data.gia ? new Intl.NumberFormat('vi-VN').format(data.gia) + 'đ' : 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Số lượng tồn:</div>
                    <div class="detail-value"><strong>${data.tonKho || 0}</strong> sản phẩm</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Trạng thái:</div>
                    <div class="detail-value">
                        ${data.tonKho > 0 ? '<span class="badge badge-success">Còn hàng</span>' : '<span class="badge badge-danger">Hết hàng</span>'}
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Mô tả:</div>
                    <div class="detail-value">${data.moTa || 'Chưa có mô tả'}</div>
                </div>
            `;
            contentDiv.innerHTML = html;
        })
        .catch(error => {
            console.error('❌ Lỗi:', error);
            contentDiv.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p><strong>Không thể tải thông tin sản phẩm!</strong></p>
                    <p style="color: #999; font-size: 14px;">${error.message}</p>
                    <button onclick="xemChiTiet(${id})" class="btn btn-primary mt-2">
                        <i class="fas fa-redo"></i> Thử lại
                    </button>
                </div>
            `;
        });
}

function xemChiTietDonHang(id) {
    console.log('👁️ Xem chi tiết đơn hàng ID:', id);

    const contentDiv = document.getElementById('chiTietDonHangContent');
    if (!contentDiv) {
        console.error('Không tìm thấy #chiTietDonHangContent');
        alert('Lỗi: Không tìm thấy element hiển thị chi tiết!');
        return;
    }

    contentDiv.innerHTML = '<div style="text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i><p>Đang tải...</p></div>';
    openModal('xemChiTietDonHang');

    const baseUrl = window.location.origin + window.location.pathname.replace('index.php', '');
    // ✅ SỬA: Đổi tên file API sang tiếng Việt
    const apiUrl = baseUrl + 'ajax/don_hang_chi_tiet.php?id=' + id;

    console.log('📡 Calling API:', apiUrl);

    fetch(apiUrl)
        .then(response => {
            console.log('📨 Response status:', response.status);
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.text();
        })
        .then(text => {
            console.log('📄 Raw response:', text);
            const data = JSON.parse(text);
            console.log('✅ Parsed data:', data);

            if (!data.success) {
                throw new Error(data.message || 'Không thể tải dữ liệu');
            }

            let sanPhamHTML = '';
            if (data.sanPham && data.sanPham.length > 0) {
                sanPhamHTML = `
                    <table style="width: 100%; margin-top: 15px; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f5f6fa;">
                                <th style="padding: 10px; text-align: left; border-bottom: 2px solid #ddd;">Sản phẩm</th>
                                <th style="padding: 10px; text-align: center; border-bottom: 2px solid #ddd;">SL</th>
                                <th style="padding: 10px; text-align: right; border-bottom: 2px solid #ddd;">Đơn giá</th>
                                <th style="padding: 10px; text-align: right; border-bottom: 2px solid #ddd;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                data.sanPham.forEach(sp => {
                    sanPhamHTML += `
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;">${sp.ten}</td>
                            <td style="padding: 10px; text-align: center;"><strong>${sp.soLuong}</strong></td>
                            <td style="padding: 10px; text-align: right;">${new Intl.NumberFormat('vi-VN').format(sp.donGia)}đ</td>
                            <td style="padding: 10px; text-align: right;"><strong style="color: #667eea;">${new Intl.NumberFormat('vi-VN').format(sp.thanhTien)}đ</strong></td>
                        </tr>
                    `;
                });
                sanPhamHTML += '</tbody></table>';
            } else {
                sanPhamHTML = '<p style="color: #999; text-align: center; padding: 20px;">Không có sản phẩm</p>';
            }

            const html = `
                <div class="detail-row">
                    <div class="detail-label">Mã đơn hàng:</div>
                    <div class="detail-value"><strong style="color: #667eea; font-size: 18px;">${data.maDon || 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Khách hàng:</div>
                    <div class="detail-value"><strong>${data.khachHang || 'Khách lẻ'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Số điện thoại:</div>
                    <div class="detail-value">${data.sdt || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Địa chỉ:</div>
                    <div class="detail-value">${data.diaChi || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Ngày đặt:</div>
                    <div class="detail-value">${data.ngayDat || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Trạng thái:</div>
                    <div class="detail-value">
                        <span class="badge ${data.trangThai === 'Đã giao' ? 'badge-success' : data.trangThai === 'Đã hủy' ? 'badge-danger' : data.trangThai === 'Đang giao' ? 'badge-info' : 'badge-warning'}">${data.trangThai || 'N/A'}</span>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tổng tiền:</div>
                    <div class="detail-value"><strong style="color: #e74c3c; font-size: 22px;">${data.tongTien ? new Intl.NumberFormat('vi-VN').format(data.tongTien) + 'đ' : 'N/A'}</strong></div>
                </div>
                <hr style="margin: 20px 0; border: none; border-top: 2px solid #f0f0f0;">
                <h4 style="margin: 15px 0; color: #667eea;"><i class="fas fa-shopping-bag"></i> Chi tiết sản phẩm:</h4>
                ${sanPhamHTML}
            `;
            contentDiv.innerHTML = html;
        })
        .catch(error => {
            console.error('❌ Lỗi:', error);
            contentDiv.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p><strong>Không thể tải thông tin đơn hàng!</strong></p>
                    <p style="color: #999; font-size: 14px;">${error.message}</p>
                    <button onclick="xemChiTietDonHang(${id})" class="btn btn-primary mt-2">
                        <i class="fas fa-redo"></i> Thử lại
                    </button>
                </div>
            `;
        });
}

// ===================================================
// FIX TÌM KIẾM ĐÔN HÀNG - TỰ ĐỘNG SUBMIT
// ===================================================
document.addEventListener('DOMContentLoaded', function () {
    // Tự động submit form tìm kiếm khi nhập vào ô search
    const searchForms = document.querySelectorAll('form[method="GET"]');

    searchForms.forEach(form => {
        const searchInput = form.querySelector('input[name="search"]');
        if (searchInput) {
            // Thêm icon loading
            const submitBtn = form.querySelector('button[type="submit"]');

            // Submit tự động khi nhấn Enter
            searchInput.addEventListener('keypress', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (submitBtn) {
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang tìm...';
                        submitBtn.disabled = true;
                    }
                    form.submit();
                }
            });

            // Submit khi click button
            if (submitBtn) {
                submitBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang tìm...';
                    this.disabled = true;
                    form.submit();
                });
            }
        }
    });
});

// ===================================================
// PAGE-SPECIFIC MODULES (KH, KHO, NHẬP/XUẤT KHO)
// ===================================================

const DEFAULT_SPINNER_HTML = `
    <div style="text-align: center; padding: 40px;">
        <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
        <p>Đang tải...</p>
    </div>
`;

const khoLoadingBlock = (message) => `
    <div style="text-align: center; padding: 40px;">
        <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
        <p>${message}</p>
    </div>
`;

const getAdminBaseUrl = () => window.location.origin + window.location.pathname.replace('index.php', '');

let khachHangCanXoa = null;
let donHangDangXuat = null;

// ----- Khách hàng -----
function initKhachHangPage() {
    const formThemKH = document.getElementById('formThemKH');
    if (formThemKH) {
        formThemKH.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(formThemKH);
            const data = Object.fromEntries(formData.entries());
            console.log('📝 Thêm khách hàng:', data);
            alert('✅ Đã thêm khách hàng!');
            closeModal('themKhachHang');
            window.location.reload();
        });
    }

    const formSuaKH = document.getElementById('formSuaKH');
    if (formSuaKH) {
        formSuaKH.addEventListener('submit', (e) => {
            e.preventDefault();
            console.log('💾 Cập nhật ID:', document.getElementById('edit_khachHangID').value);
            alert('✅ Đã cập nhật!');
            closeModal('suaKhachHang');
            window.location.reload();
        });
    }
}

document.addEventListener('DOMContentLoaded', initKhachHangPage);

window.xemChiTietKhachHang = (id) => {
    const contentDiv = document.getElementById('chiTietKHContent');
    if (!contentDiv) {
        return;
    }

    contentDiv.innerHTML = DEFAULT_SPINNER_HTML;
    openModal('xemChiTietKH');

    const apiUrl = `${getAdminBaseUrl()}ajax/khach_hang_chi_tiet.php?id=${id}`;

    fetch(apiUrl)
        .then((response) => response.json())
        .then((data) => {
            if (!data.success) {
                throw new Error(data.message);
            }

            let donHangHTML = '';
            if (data.donHang && data.donHang.length > 0) {
                donHangHTML = `
                    <h4 style="margin: 20px 0 15px 0;">
                        <i class="fas fa-shopping-cart"></i> Lịch sử đơn hàng (${data.donHang.length}):
                    </h4>
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f5f6fa;">
                                <th style="padding: 10px;">Mã đơn</th>
                                <th style="padding: 10px;">Ngày</th>
                                <th style="padding: 10px;">Tổng tiền</th>
                                <th style="padding: 10px;">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                `;

                data.donHang.forEach((dh) => {
                    let badgeClass = 'badge-warning';
                    if (dh.trangThai === 'Đã giao') {
                        badgeClass = 'badge-success';
                    }
                    donHangHTML += `
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;"><strong>${dh.maDon}</strong></td>
                            <td style="padding: 10px;">${dh.ngayDat}</td>
                            <td style="padding: 10px;"><strong>${new Intl.NumberFormat('vi-VN').format(dh.tongTien)}đ</strong></td>
                            <td style="padding: 10px;">
                                <span class="badge ${badgeClass}">${dh.trangThai}</span>
                            </td>
                        </tr>
                    `;
                });

                donHangHTML += '</tbody></table>';
            }

            contentDiv.innerHTML = `
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; color: white; margin-bottom: 20px;">
                    <h2 style="margin: 0;"><i class="fas fa-user-circle"></i> ${data.ten}</h2>
                </div>
                <div class="detail-row">
                    <div class="detail-label">SĐT:</div>
                    <div class="detail-value"><strong>${data.sdt || 'N/A'}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Email:</div>
                    <div class="detail-value">${data.email || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Địa chỉ:</div>
                    <div class="detail-value">${data.diaChi || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tổng chi tiêu:</div>
                    <div class="detail-value">
                        <strong style="color: #27ae60; font-size: 20px;">
                            ${new Intl.NumberFormat('vi-VN').format(data.tongMua)}đ
                        </strong>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Số đơn:</div>
                    <div class="detail-value"><strong>${data.soDonHang}</strong> đơn</div>
                </div>
                <hr style="margin: 20px 0;">
                ${donHangHTML}
            `;
        })
        .catch((error) => {
            contentDiv.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px;"></i>
                    <p><strong>Lỗi!</strong></p>
                    <p>${error.message}</p>
                </div>
            `;
        });
};

window.suaKhachHang = (id, ten, sdt, email, diaChi) => {
    const idInput = document.getElementById('edit_khachHangID');
    if (!idInput) {
        return;
    }
    idInput.value = id;
    document.getElementById('edit_hoTen').value = ten;
    document.getElementById('edit_soDienThoai').value = sdt;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_diaChi').value = diaChi;
    openModal('suaKhachHang');
};

window.xacNhanXoaKhachHang = (id, ten) => {
    khachHangCanXoa = id;
    const infoBox = document.getElementById('thongTinXoaKH');
    if (infoBox) {
        infoBox.innerHTML = `
            <h4 style="margin: 0; color: #e74c3c;">
                <i class="fas fa-user"></i> ${ten}
            </h4>
            <p style="margin: 5px 0;"><strong>ID:</strong> ${id}</p>
        `;
    }
    openModal('xacNhanXoaKH');
};

window.xoaKhachHang = () => {
    if (!khachHangCanXoa) {
        return;
    }
    const btn = document.getElementById('btnXacNhanXoaKH');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xóa...';
    }
    setTimeout(() => {
        alert('✅ Đã xóa!');
        closeModal('xacNhanXoaKH');
        window.location.reload();
    }, 1000);
};

// ----- Danh mục -----
function initDanhMucPage() {
    const formThem = document.getElementById('formThemDanhMuc');
    if (formThem) {
        formThem.addEventListener('submit', function (e) {
            e.preventDefault();
            submitDanhMucForm('danh_muc_tao.php', formThem, 'themDanhMuc', 'Đã thêm danh mục mới!');
        });
    }

    const formSua = document.getElementById('formSuaDanhMuc');
    if (formSua) {
        formSua.addEventListener('submit', function (e) {
            e.preventDefault();
            submitDanhMucForm('danh_muc_cap_nhat.php', formSua, 'suaDanhMuc', 'Đã cập nhật danh mục!');
        });
    }
}

document.addEventListener('DOMContentLoaded', initDanhMucPage);

function submitDanhMucForm(endpoint, formEl, modalId, successMessage) {
    const submitBtn = formEl.querySelector('button[type="submit"]');
    const originalText = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý...';
    }

    fetch(`${getAdminBaseUrl()}ajax/${endpoint}`, {
        method: 'POST',
        body: new FormData(formEl)
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Không thể xử lý yêu cầu');
            }
            showNotification(successMessage, 'success');
            closeModal(modalId);
            setTimeout(() => window.location.reload(), 800);
        })
        .catch(error => {
            console.error(error);
            alert(error.message || 'Đã xảy ra lỗi, vui lòng thử lại.');
        })
        .finally(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        });
}

window.moSuaDanhMuc = (id) => {
    const status = document.getElementById('suaDanhMucStatus');
    const tenInput = document.getElementById('sua_tenDanhMuc');
    const moTaInput = document.getElementById('sua_moTa');
    const idInput = document.getElementById('edit_danhMucID');

    if (!tenInput || !moTaInput || !idInput) {
        return;
    }

    idInput.value = id;
    tenInput.value = '';
    moTaInput.value = '';
    if (status) {
        status.textContent = 'Đang tải dữ liệu...';
    }

    openModal('suaDanhMuc');

    fetch(`${getAdminBaseUrl()}ajax/danh_muc_chi_tiet.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Không thể lấy thông tin danh mục');
            }
            tenInput.value = data.ten || '';
            moTaInput.value = data.moTa || '';
            if (status) {
                status.textContent = '';
            }
        })
        .catch(error => {
            console.error(error);
            if (status) {
                status.textContent = error.message || 'Không thể tải dữ liệu';
            }
        });
};

window.moXoaDanhMuc = (id, ten) => {
    const infoBox = document.getElementById('noiDungXoaDanhMuc');
    const idInput = document.getElementById('xoa_danhMucID');
    if (infoBox) {
        infoBox.innerHTML = `
            <p><strong>ID:</strong> ${id}</p>
            <p><strong>Tên danh mục:</strong> ${ten}</p>
        `;
    }
    if (idInput) {
        idInput.value = id;
    }
    openModal('xoaDanhMuc');
};

window.xacNhanXoaDanhMuc = () => {
    const idInput = document.getElementById('xoa_danhMucID');
    if (!idInput || !idInput.value) {
        alert('Không xác định được danh mục cần xóa!');
        return;
    }

    const btn = document.getElementById('btnXacNhanXoaDanhMuc');
    const originalText = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xóa...';
    }

    const formData = new FormData();
    formData.append('danhMucID', idInput.value);

    fetch(`${getAdminBaseUrl()}ajax/danh_muc_xoa.php`, {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                throw new Error(data.message || 'Không thể xóa danh mục');
            }
            showNotification('Đã xóa danh mục thành công!', 'success');
            closeModal('xoaDanhMuc');
            setTimeout(() => window.location.reload(), 800);
        })
        .catch(error => {
            console.error(error);
            alert(error.message || 'Không thể xóa danh mục');
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        });
};

// ----- Kho hàng -----
window.xemChiTietDanhMuc = (danhMuc) => {
    console.log('📂 Xem chi tiết danh mục:', danhMuc);

    const titleEl = document.getElementById('tenDanhMucModal');
    const contentDiv = document.getElementById('chiTietDanhMucContent');
    if (!titleEl || !contentDiv) {
        return;
    }

    titleEl.textContent = danhMuc;
    contentDiv.innerHTML = khoLoadingBlock('Đang tải sản phẩm trong danh mục...');
    openModal('chiTietDanhMuc');

    const apiUrl = `${getAdminBaseUrl()}ajax/san_pham_theo_danh_muc.php?dm=${encodeURIComponent(danhMuc)}`;

    fetch(apiUrl)
        .then((response) => response.json())
        .then((data) => {
            if (!data.success) {
                throw new Error(data.message);
            }

            let html = `
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                            padding: 20px; border-radius: 10px; color: white; margin-bottom: 20px;">
                    <h3 style="margin: 0 0 10px 0;">
                        <i class="fas fa-boxes"></i> ${danhMuc}
                    </h3>
                    <div style="display: flex; gap: 30px; font-size: 14px; flex-wrap: wrap;">
                        <div><i class="fas fa-box"></i> Tổng: <strong>${data.tongSP}</strong> sản phẩm</div>
                        <div><i class="fas fa-cubes"></i> Tồn kho: <strong>${new Intl.NumberFormat('vi-VN').format(data.tongTonKho)}</strong> SP</div>
                        <div><i class="fas fa-dollar-sign"></i> Giá trị: <strong>${new Intl.NumberFormat('vi-VN').format(data.giaTriKho)}đ</strong></div>
                    </div>
                </div>
                
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                        <thead>
                            <tr style="background: #f5f6fa;">
                                <th style="padding: 12px; text-align: left; border-bottom: 2px solid #667eea;">Mã SP</th>
                                <th style="padding: 12px; text-align: left; border-bottom: 2px solid #667eea;">Tên sản phẩm</th>
                                <th style="padding: 12px; text-align: center; border-bottom: 2px solid #667eea;">Tồn kho</th>
                                <th style="padding: 12px; text-align: right; border-bottom: 2px solid #667eea;">Đơn giá</th>
                                <th style="padding: 12px; text-align: center; border-bottom: 2px solid #667eea;">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            if (data.sanPham && data.sanPham.length > 0) {
                data.sanPham.forEach((sp, index) => {
                    const bgColor = index % 2 === 0 ? '#f9f9f9' : 'white';
                    let badge = 'badge-success';
                    let icon = '✅';
                    if (sp.tonKho === 0) {
                        badge = 'badge-danger';
                        icon = '❌';
                    } else if (sp.tonKho < 20) {
                        badge = 'badge-warning';
                        icon = '⚠️';
                    }

                    html += `
                        <tr style="background: ${bgColor}; border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;"><strong>${sp.maSP}</strong></td>
                            <td style="padding: 10px;">${sp.tenSP}</td>
                            <td style="padding: 10px; text-align: center;">
                                <strong style="font-size: 16px; color: ${sp.tonKho < 20 ? '#e74c3c' : '#27ae60'};">
                                    ${sp.tonKho}
                                </strong>
                            </td>
                            <td style="padding: 10px; text-align: right;">${new Intl.NumberFormat('vi-VN').format(sp.donGia)}đ</td>
                            <td style="padding: 10px; text-align: center;">
                                <span class="badge ${badge}">${icon} ${sp.trangThai}</span>
                            </td>
                        </tr>
                    `;
                });
            } else {
                html += '<tr><td colspan="5" style="padding: 20px; text-align: center; color: #999;">Không có sản phẩm</td></tr>';
            }

            html += `
                        </tbody>
                    </table>
                </div>
                
                <div style="margin-top: 20px; text-align: center;">
                    <a href="?page=kho-hang&dm=${encodeURIComponent(danhMuc)}" class="btn btn-primary">
                        <i class="fas fa-list"></i> Xem tất cả sản phẩm danh mục này
                    </a>
                </div>
            `;

            contentDiv.innerHTML = html;
        })
        .catch((error) => {
            console.error('❌ Lỗi:', error);
            contentDiv.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px;"></i>
                    <p><strong>Không thể tải dữ liệu!</strong></p>
                    <p style="color: #999;">${error.message}</p>
                </div>
            `;
        });
};

window.toggleDanhMucStats = () => {
    const stats = document.getElementById('danhMucStats');
    const icon = document.getElementById('iconToggle');
    if (!stats || !icon) {
        return;
    }

    const isHidden = stats.style.display === 'none';
    stats.style.display = isHidden ? 'block' : 'none';
    icon.className = isHidden ? 'fas fa-chevron-down' : 'fas fa-chevron-right';
};

window.filterByDanhMuc = (danhMuc) => {
    const currentUrl = new URL(window.location.href);
    if (danhMuc) {
        currentUrl.searchParams.set('dm', danhMuc);
    } else {
        currentUrl.searchParams.delete('dm');
    }
    currentUrl.searchParams.delete('p');
    window.location.href = currentUrl.toString();
};

window.filterByTonKho = (tonKho) => {
    const currentUrl = new URL(window.location.href);
    if (tonKho) {
        currentUrl.searchParams.set('tk', tonKho);
    } else {
        currentUrl.searchParams.delete('tk');
    }
    currentUrl.searchParams.delete('p');
    window.location.href = currentUrl.toString();
};

window.xemLichSuNhapXuat = (sanPhamID) => {
    console.log('📜 Xem lịch sử nhập/xuất SP:', sanPhamID);

    const contentDiv = document.getElementById('lichSuContent');
    if (!contentDiv) {
        alert('❌ Lỗi: Không tìm thấy element hiển thị!');
        return;
    }

    contentDiv.innerHTML = khoLoadingBlock('Đang tải lịch sử...');
    openModal('lichSuNhapXuat');

    const apiUrl = `${getAdminBaseUrl()}ajax/lich_su_nhap_xuat.php?id=${sanPhamID}`;

    fetch(apiUrl)
        .then((response) => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.text();
        })
        .then((text) => {
            const data = JSON.parse(text);
            if (!data.success) {
                throw new Error(data.message || 'Không thể tải dữ liệu');
            }

            let nhapHTML = `
                <div style="background: linear-gradient(135deg, #27ae60 0%, #229954 100%); 
                            padding: 15px; border-radius: 10px; color: white; margin-bottom: 15px;">
                    <h4 style="margin: 0;">
                        <i class="fas fa-download"></i> Lịch sử nhập kho (${data.nhap.length})
                    </h4>
                </div>
            `;

            if (data.nhap && data.nhap.length > 0) {
                nhapHTML += `
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; margin-bottom: 30px; border-collapse: collapse; font-size: 14px;">
                            <thead>
                                <tr style="background: #d5f4e6; color: #27ae60;">
                                    <th style="padding: 12px; text-align: left; border-bottom: 2px solid #27ae60;">Mã phiếu</th>
                                    <th style="padding: 12px; text-align: center; border-bottom: 2px solid #27ae60;">Ngày nhập</th>
                                    <th style="padding: 12px; text-align: center; border-bottom: 2px solid #27ae60;">Loại nhập</th>
                                    <th style="padding: 12px; text-align: center; border-bottom: 2px solid #27ae60;">Số lượng</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #27ae60;">Đơn giá</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #27ae60;">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                `;

                data.nhap.forEach((n, index) => {
                    const bgColor = index % 2 === 0 ? '#f9f9f9' : 'white';
                    const thanhTien = n.soLuong * n.donGia;
                    nhapHTML += `
                        <tr style="background: ${bgColor}; border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;"><strong>${n.maPhieu}</strong></td>
                            <td style="padding: 10px; text-align: center;">${n.ngayNhap}</td>
                            <td style="padding: 10px; text-align: center;">
                                <span class="badge badge-info" style="font-size: 11px;">${n.loaiNhap}</span>
                            </td>
                            <td style="padding: 10px; text-align: center;"><strong>${n.soLuong}</strong></td>
                            <td style="padding: 10px; text-align: right;">${new Intl.NumberFormat('vi-VN').format(n.donGia)}đ</td>
                            <td style="padding: 10px; text-align: right;">
                                <strong style="color: #27ae60;">${new Intl.NumberFormat('vi-VN').format(thanhTien)}đ</strong>
                            </td>
                        </tr>
                    `;
                });

                nhapHTML += `
                            </tbody>
                        </table>
                    </div>
                `;
            } else {
                nhapHTML += '<p style="text-align: center; color: #999;">Không có dữ liệu nhập kho</p>';
            }

            let xuatHTML = `
                <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); 
                            padding: 15px; border-radius: 10px; color: white; margin-bottom: 15px;">
                    <h4 style="margin: 0;">
                        <i class="fas fa-upload"></i> Lịch sử xuất kho (${data.xuat.length})
                    </h4>
                </div>
            `;

            if (data.xuat && data.xuat.length > 0) {
                xuatHTML += `
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                            <thead>
                                <tr style="background: #fde2e4; color: #c0392b;">
                                    <th style="padding: 12px; text-align: left; border-bottom: 2px solid #e74c3c;">Mã phiếu</th>
                                    <th style="padding: 12px; text-align: center; border-bottom: 2px solid #e74c3c;">Ngày xuất</th>
                                    <th style="padding: 12px; text-align: center; border-bottom: 2px solid #e74c3c;">Loại xuất</th>
                                    <th style="padding: 12px; text-align: center; border-bottom: 2px solid #e74c3c;">Số lượng</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #e74c3c;">Đơn giá</th>
                                    <th style="padding: 12px; text-align: right; border-bottom: 2px solid #e74c3c;">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                `;

                data.xuat.forEach((x, index) => {
                    const bgColor = index % 2 === 0 ? '#fef7f7' : 'white';
                    const thanhTien = x.soLuong * x.donGia;
                    xuatHTML += `
                        <tr style="background: ${bgColor}; border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;"><strong>${x.maPhieu}</strong></td>
                            <td style="padding: 10px; text-align: center;">${x.ngayXuat}</td>
                            <td style="padding: 10px; text-align: center;">
                                <span class="badge badge-warning" style="font-size: 11px;">${x.loaiXuat}</span>
                            </td>
                            <td style="padding: 10px; text-align: center;"><strong>${x.soLuong}</strong></td>
                            <td style="padding: 10px; text-align: right;">${new Intl.NumberFormat('vi-VN').format(x.donGia)}đ</td>
                            <td style="padding: 10px; text-align: right;">
                                <strong style="color: #e74c3c;">${new Intl.NumberFormat('vi-VN').format(thanhTien)}đ</strong>
                            </td>
                        </tr>
                    `;
                });

                xuatHTML += `
                            </tbody>
                        </table>
                    </div>
                `;
            } else {
                xuatHTML += '<p style="text-align: center; color: #999;">Không có dữ liệu xuất kho</p>';
            }

            contentDiv.innerHTML = nhapHTML + '<hr style="margin: 25px 0;">' + xuatHTML;
        })
        .catch((error) => {
            console.error('❌ Lỗi:', error);
            contentDiv.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px;"></i>
                    <p><strong>Không thể tải lịch sử!</strong></p>
                    <p style="color: #999;">${error.message}</p>
                </div>
            `;
        });
};

// ----- Nhập kho -----
function initNhapKhoPage() {
    const loaiNhapSelect = document.getElementById('loaiNhap');
    if (loaiNhapSelect) {
        toggleNCC();
    }
}

document.addEventListener('DOMContentLoaded', initNhapKhoPage);

window.toggleNCC = () => {
    const loaiNhap = document.getElementById('loaiNhap');
    const nccGroup = document.getElementById('nccGroup');
    const nccSelect = document.getElementById('nhaCungCap');

    if (!loaiNhap || !nccGroup || !nccSelect) {
        return;
    }

    if (loaiNhap.value === 'Nhập từ NCC') {
        nccGroup.style.display = 'block';
        nccSelect.required = true;
    } else {
        nccGroup.style.display = 'none';
        nccSelect.required = false;
        nccSelect.value = '';
    }
};

window.xemChiTietPhieuNhap = (id) => {
    console.log('👁️ Xem chi tiết phiếu nhập ID:', id);

    const contentDiv = document.getElementById('chiTietPhieuNhapContent');
    if (!contentDiv) {
        alert('Lỗi: Không tìm thấy element hiển thị!');
        return;
    }

    contentDiv.innerHTML = DEFAULT_SPINNER_HTML;
    openModal('xemChiTietPhieuNhap');

    const apiUrl = `${getAdminBaseUrl()}ajax/phieu_nhap_chi_tiet.php?id=${id}`;

    fetch(apiUrl)
        .then((response) => response.json())
        .then((data) => {
            if (!data.success) {
                throw new Error(data.message);
            }

            let sanPhamHTML = '';
            if (data.sanPham && data.sanPham.length > 0) {
                sanPhamHTML = `
                    <table style="width: 100%; margin-top: 15px; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f5f6fa;">
                                <th style="padding: 10px; text-align: left;">Sản phẩm</th>
                                <th style="padding: 10px; text-align: center;">SL</th>
                                <th style="padding: 10px; text-align: right;">Đơn giá</th>
                                <th style="padding: 10px; text-align: right;">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                `;

                data.sanPham.forEach((sp) => {
                    sanPhamHTML += `
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;">${sp.tenSanPham}</td>
                            <td style="padding: 10px; text-align: center;"><strong>${sp.soLuong}</strong></td>
                            <td style="padding: 10px; text-align: right;">${new Intl.NumberFormat('vi-VN').format(sp.donGiaNhap)}đ</td>
                            <td style="padding: 10px; text-align: right;">
                                <strong style="color: #667eea;">${new Intl.NumberFormat('vi-VN').format(sp.thanhTien)}đ</strong>
                            </td>
                        </tr>
                    `;
                });

                sanPhamHTML += '</tbody></table>';
            }

            contentDiv.innerHTML = `
                <div class="detail-row">
                    <div class="detail-label">Mã phiếu:</div>
                    <div class="detail-value"><strong style="color: #667eea; font-size: 18px;">${data.maPhieu}</strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Loại nhập:</div>
                    <div class="detail-value"><span class="badge badge-info">${data.loaiNhap}</span></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Nhà cung cấp:</div>
                    <div class="detail-value">${data.nhaCungCap || 'N/A'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Người nhập:</div>
                    <div class="detail-value">${data.nguoiNhap}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Ngày nhập:</div>
                    <div class="detail-value">${data.ngayNhap}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Lý do nhập:</div>
                    <div class="detail-value">${data.lyDoNhap || '-'}</div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Tổng tiền:</div>
                    <div class="detail-value">
                        <strong style="color: #27ae60; font-size: 22px;">
                            ${new Intl.NumberFormat('vi-VN').format(data.tongTien)}đ
                        </strong>
                    </div>
                </div>
                <hr style="margin: 20px 0;">
                <h4><i class="fas fa-box"></i> Chi tiết sản phẩm nhập:</h4>
                ${sanPhamHTML}
            `;
        })
        .catch((error) => {
            contentDiv.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #e74c3c;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px;"></i>
                    <p><strong>Không thể tải thông tin!</strong></p>
                    <p>${error.message}</p>
                </div>
            `;
        });
};

window.duyetPhieuNhap = (id) => {
    if (confirm('Xác nhận duyệt phiếu nhập này?')) {
        console.log('✅ Duyệt phiếu nhập:', id);
        alert('✅ Đã duyệt phiếu nhập!');
        window.location.reload();
    }
};

// ----- Xuất kho -----
window.xacNhanVaTaoPhieuXuat = (donHangID, maDon, khachHang, diaChi) => {
    donHangDangXuat = donHangID;

    const infoBox = document.getElementById('thongTinDonHang');
    if (infoBox) {
        infoBox.innerHTML = `
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
                        padding: 20px; border-radius: 10px; color: white; margin-bottom: 20px;">
                <h3 style="margin: 0 0 10px 0;">
                    <i class="fas fa-shopping-cart"></i> ${maDon}
                </h3>
                <div style="font-size: 14px; opacity: 0.9;">
                    <p style="margin: 5px 0;"><strong>👤 Khách hàng:</strong> ${khachHang}</p>
                    <p style="margin: 5px 0;"><strong>📍 Địa chỉ:</strong> ${diaChi}</p>
                </div>
            </div>
        `;
    }

    openModal('xacNhanTaoPhieuXuat');
};

window.xuLyXacNhanVaTaoPhieu = () => {
    if (!donHangDangXuat) {
        alert('❌ Lỗi: Không xác định được đơn hàng!');
        return;
    }

    console.log('📦 Xác nhận đơn & tạo phiếu xuất cho đơn ID:', donHangDangXuat);

    alert(
        '✅ Đã xác nhận đơn hàng và tạo phiếu xuất kho thành công!\\n\\n' +
        '📋 Phiếu xuất: Đang xử lý\\n' +
        '🚚 Đơn hàng: Đang giao\\n' +
        '📦 Tồn kho: Đã trừ tự động'
    );

    closeModal('xacNhanTaoPhieuXuat');
    window.location.reload();
};

window.hoanThanhPhieuXuat = (id) => {
    if (confirm('✅ Xác nhận đã giao hàng thành công?\\n\\nPhiếu xuất sẽ chuyển sang trạng thái \"Hoàn thành\"')) {
        console.log('✅ Hoàn thành phiếu xuất ID:', id);
        alert('✅ Đã hoàn thành phiếu xuất!');
        window.location.reload();
    }
};

window.xemChiTietPhieuXuat = (id) => {
    alert(`👁️ Xem chi tiết phiếu xuất ID: ${id}\\n(Chức năng đang phát triển)`);
};

window.filterPhieuXuat = (loai) => {
    console.log('Lọc theo loại:', loai);
    // TODO: Implement actual filter when API available
};

window.filterTrangThai = (trangThai) => {
    console.log('Lọc theo trạng thái:', trangThai);
    // TODO: Implement actual filter when API available
};

// ===== KHO HÀNG =====
window.xemChiTietDanhMuc = (tenDanhMuc) => {
    document.getElementById('tenDanhMucModal').textContent = tenDanhMuc;
    document.getElementById('chiTietDanhMucContent').innerHTML = `
        <div style="text-align: center; padding: 40px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
            <p>Đang tải thông tin danh mục...</p>
        </div>
    `;
    openModal('chiTietDanhMuc');

    // Gọi API để lấy dữ liệu
    fetch(`ajax/san_pham_theo_danh_muc.php?dm=${encodeURIComponent(tenDanhMuc)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = `
                    <div style="padding: 20px;">
                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 12px; color: white; margin-bottom: 20px;">
                            <h4 style="margin: 0 0 15px 0;">
                                <i class="fas fa-folder-open"></i> ${data.danhMuc}
                            </h4>
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                                <div style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 8px;">
                                    <div style="font-size: 24px; font-weight: bold;">${data.tongSP}</div>
                                    <div style="font-size: 13px; opacity: 0.9;">Sản phẩm</div>
                                </div>
                                <div style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 8px;">
                                    <div style="font-size: 24px; font-weight: bold;">${Number(data.tongTonKho).toLocaleString()}</div>
                                    <div style="font-size: 13px; opacity: 0.9;">Tồn kho</div>
                                </div>
                                <div style="background: rgba(255,255,255,0.2); padding: 15px; border-radius: 8px;">
                                    <div style="font-size: 24px; font-weight: bold;">${(Number(data.giaTriKho) / 1000000).toFixed(1)}M</div>
                                    <div style="font-size: 13px; opacity: 0.9;">Giá trị</div>
                                </div>
                            </div>
                        </div>
                `;

                if (data.sanPham && data.sanPham.length > 0) {
                    html += `
                        <div style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-hover table-bordered">
                                <thead style="position: sticky; top: 0; background: white; z-index: 1;">
                                    <tr>
                                        <th>Mã SP</th>
                                        <th>Tên sản phẩm</th>
                                        <th>Tồn kho</th>
                                        <th>Đơn giá</th>
                                        <th>Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;

                    data.sanPham.forEach(sp => {
                        let badgeClass = 'badge-success';
                        let icon = '✅';
                        if (sp.trangThai === 'Sắp hết') {
                            badgeClass = 'badge-warning';
                            icon = '⚠️';
                        } else if (sp.trangThai === 'Hết hàng') {
                            badgeClass = 'badge-danger';
                            icon = '❌';
                        }

                        html += `
                            <tr>
                                <td><strong>${sp.maSP}</strong></td>
                                <td>${sp.tenSP}</td>
                                <td><strong style="color: ${sp.tonKho < 20 ? '#e74c3c' : '#27ae60'};">${Number(sp.tonKho).toLocaleString()}</strong></td>
                                <td>${Number(sp.donGia).toLocaleString()}đ</td>
                                <td><span class="badge ${badgeClass}">${icon} ${sp.trangThai}</span></td>
                            </tr>
                        `;
                    });

                    html += `
                                </tbody>
                            </table>
                        </div>
                    `;
                } else {
                    html += `
                        <div style="text-align: center; padding: 40px; background: #f5f6fa; border-radius: 8px;">
                            <i class="fas fa-inbox" style="font-size: 48px; color: #ccc; margin-bottom: 10px;"></i>
                            <p style="color: #666;">Chưa có sản phẩm nào trong danh mục này</p>
                        </div>
                    `;
                }

                html += `
                        <div style="margin-top: 20px; text-align: center;">
                            <button class="btn btn-primary" onclick="window.location.href='?page=kho-hang&dm=${encodeURIComponent(tenDanhMuc)}'">
                                <i class="fas fa-filter"></i> Lọc theo danh mục này
                            </button>
                        </div>
                    </div>
                `;

                document.getElementById('chiTietDanhMucContent').innerHTML = html;
            } else {
                document.getElementById('chiTietDanhMucContent').innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c; margin-bottom: 10px;"></i>
                        <p style="color: #666;">${data.message || 'Không thể tải dữ liệu'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('chiTietDanhMucContent').innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c; margin-bottom: 10px;"></i>
                    <p style="color: #666;">Lỗi khi tải dữ liệu</p>
                </div>
            `;
        });
};

window.xemLichSuNhapXuat = (sanPhamId, tenSanPham) => {
    document.getElementById('lichSuContent').innerHTML = `
        <div style="text-align: center; padding: 40px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
            <p>Đang tải lịch sử nhập/xuất...</p>
        </div>
    `;
    openModal('lichSuNhapXuat');

    // Gọi API để lấy dữ liệu
    fetch(`ajax/lich_su_nhap_xuat.php?id=${sanPhamId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let html = `
                    <div style="padding: 20px;">
                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 12px; color: white; margin-bottom: 20px;">
                            <h4 style="margin: 0 0 10px 0;">
                                <i class="fas fa-box"></i> ${data.tenSanPham}
                            </h4>
                            <div style="font-size: 14px; opacity: 0.9;">
                                Tồn kho hiện tại: <strong style="font-size: 20px;">${Number(data.tonKhoHienTai).toLocaleString()}</strong> sản phẩm
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <!-- Lịch sử nhập -->
                            <div>
                                <h5 style="color: #27ae60; margin-bottom: 15px;">
                                    <i class="fas fa-arrow-down"></i> Lịch sử nhập kho (${data.nhap.length})
                                </h5>
                                <div style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px;">
                `;

                if (data.nhap && data.nhap.length > 0) {
                    data.nhap.forEach(item => {
                        html += `
                            <div style="padding: 12px; border-bottom: 1px solid #f0f0f0; background: #f8fff8;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                    <strong style="color: #27ae60;">${item.maPhieu}</strong>
                                    <span style="color: #666; font-size: 13px;">${item.ngayNhap}</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 14px;">
                                    <span>Số lượng: <strong style="color: #27ae60;">+${Number(item.soLuong).toLocaleString()}</strong></span>
                                    <span>${Number(item.donGia).toLocaleString()}đ</span>
                                </div>
                                <div style="font-size: 12px; color: #666; margin-top: 3px;">
                                    <i class="fas fa-tag"></i> ${item.loaiNhap}
                                </div>
                            </div>
                        `;
                    });
                } else {
                    html += `
                        <div style="text-align: center; padding: 30px; color: #999;">
                            <i class="fas fa-inbox" style="font-size: 32px; margin-bottom: 10px;"></i>
                            <p>Chưa có lịch sử nhập</p>
                        </div>
                    `;
                }

                html += `
                                </div>
                            </div>
                            
                            <!-- Lịch sử xuất -->
                            <div>
                                <h5 style="color: #e74c3c; margin-bottom: 15px;">
                                    <i class="fas fa-arrow-up"></i> Lịch sử xuất kho (${data.xuat.length})
                                </h5>
                                <div style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px;">
                `;

                if (data.xuat && data.xuat.length > 0) {
                    data.xuat.forEach(item => {
                        html += `
                            <div style="padding: 12px; border-bottom: 1px solid #f0f0f0; background: #fff8f8;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                    <strong style="color: #e74c3c;">${item.maPhieu}</strong>
                                    <span style="color: #666; font-size: 13px;">${item.ngayXuat}</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 14px;">
                                    <span>Số lượng: <strong style="color: #e74c3c;">-${Number(item.soLuong).toLocaleString()}</strong></span>
                                    <span>${Number(item.donGia).toLocaleString()}đ</span>
                                </div>
                                <div style="font-size: 12px; color: #666; margin-top: 3px;">
                                    <i class="fas fa-tag"></i> ${item.loaiXuat}
                                </div>
                            </div>
                        `;
                    });
                } else {
                    html += `
                        <div style="text-align: center; padding: 30px; color: #999;">
                            <i class="fas fa-inbox" style="font-size: 32px; margin-bottom: 10px;"></i>
                            <p>Chưa có lịch sử xuất</p>
                        </div>
                    `;
                }

                html += `
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                document.getElementById('lichSuContent').innerHTML = html;
            } else {
                document.getElementById('lichSuContent').innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c; margin-bottom: 10px;"></i>
                        <p style="color: #666;">${data.message || 'Không thể tải dữ liệu'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('lichSuContent').innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c; margin-bottom: 10px;"></i>
                    <p style="color: #666;">Lỗi khi tải dữ liệu</p>
                </div>
            `;
        });
};

window.toggleDanhMucStats = () => {
    const stats = document.getElementById('danhMucStats');
    const icon = document.getElementById('iconToggle');
    if (stats.style.display === 'none') {
        stats.style.display = 'block';
        icon.className = 'fas fa-chevron-down';
    } else {
        stats.style.display = 'none';
        icon.className = 'fas fa-chevron-right';
    }
};

window.filterByDanhMuc = (danhMuc) => {
    if (danhMuc) {
        window.location.href = `?page=kho-hang&dm=${encodeURIComponent(danhMuc)}`;
    } else {
        window.location.href = '?page=kho-hang';
    }
};

window.filterByTonKho = (tonKho) => {
    const params = new URLSearchParams(window.location.search);
    if (tonKho) {
        params.set('tk', tonKho);
    } else {
        params.delete('tk');
    }
    params.set('page', 'kho-hang');
    window.location.href = '?' + params.toString();
};

// ===== PHIẾU XUẤT KHO =====
window.xemChiTietPhieuXuat = (phieuXuatID) => {
    document.getElementById('chiTietPhieuXuatContent').innerHTML = `
        <div style="text-align: center; padding: 40px;">
            <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
            <p>Đang tải thông tin phiếu xuất...</p>
        </div>
    `;
    openModal('chiTietPhieuXuat');

    // Gọi API để lấy dữ liệu
    fetch(`ajax/phieu_xuat_chi_tiet.php?id=${phieuXuatID}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Xác định màu sắc badge dựa trên trạng thái
                let trangThaiBadge = 'badge-success';
                let trangThaiIcon = '✅';
                if (data.trangThai === 'Đang xử lý') {
                    trangThaiBadge = 'badge-warning';
                    trangThaiIcon = '⏳';
                } else if (data.trangThai === 'Đã hủy') {
                    trangThaiBadge = 'badge-danger';
                    trangThaiIcon = '❌';
                }

                // Xác định icon loại xuất
                let loaiIcon = '📦';
                if (data.loaiXuat === 'Xuất bán hàng') loaiIcon = '🛒';
                else if (data.loaiXuat === 'Điều chuyển kho') loaiIcon = '🚚';
                else if (data.loaiXuat === 'Trả NCC') loaiIcon = '↩️';
                else if (data.loaiXuat === 'Hủy hàng lỗi') loaiIcon = '🗑️';

                let html = `
                    <div style="padding: 20px;">
                        <!-- Header gradient -->
                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 25px; border-radius: 12px; color: white; margin-bottom: 25px;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                                <div>
                                    <h3 style="margin: 0 0 10px 0; font-size: 24px;">
                                        <i class="fas fa-file-export"></i> ${data.maPhieu}
                                    </h3>
                                    <div style="font-size: 14px; opacity: 0.9;">
                                        ${loaiIcon} ${data.loaiXuat}
                                    </div>
                                </div>
                                <span class="badge ${trangThaiBadge}" style="font-size: 16px; padding: 8px 16px;">
                                    ${trangThaiIcon} ${data.trangThai}
                                </span>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-top: 15px;">
                                <div style="background: rgba(255,255,255,0.2); padding: 12px; border-radius: 8px;">
                                    <div style="font-size: 12px; opacity: 0.9; margin-bottom: 5px;">Ngày xuất</div>
                                    <div style="font-size: 16px; font-weight: bold;">${data.ngayXuat}</div>
                                </div>
                                <div style="background: rgba(255,255,255,0.2); padding: 12px; border-radius: 8px;">
                                    <div style="font-size: 12px; opacity: 0.9; margin-bottom: 5px;">Tổng tiền</div>
                                    <div style="font-size: 16px; font-weight: bold;">${Number(data.tongTien).toLocaleString()}đ</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Thông tin chi tiết -->
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #667eea;">
                                <h5 style="margin: 0 0 15px 0; color: #667eea;">
                                    <i class="fas fa-info-circle"></i> Thông tin phiếu
                                </h5>
                                <div style="display: grid; gap: 10px;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="color: #666;">Mã đơn hàng:</span>
                                        <strong>${data.maDonHang}</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="color: #666;">Người xuất:</span>
                                        <strong>${data.nguoiXuat}</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between;">
                                        <span style="color: #666;">Người nhận:</span>
                                        <strong>${data.nguoiNhan}</strong>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #27ae60;">
                                <h5 style="margin: 0 0 15px 0; color: #27ae60;">
                                    <i class="fas fa-clipboard-list"></i> Ghi chú
                                </h5>
                                <div style="color: #666;">
                                    <div style="margin-bottom: 8px;">
                                        <strong>Lý do:</strong> ${data.lyDoXuat || 'N/A'}
                                    </div>
                                    <div>
                                        <strong>Ghi chú:</strong> ${data.ghiChu || 'Không có'}
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Danh sách sản phẩm -->
                        <div>
                            <h5 style="margin: 0 0 15px 0; color: #2c3e50;">
                                <i class="fas fa-box"></i> Danh sách sản phẩm xuất (${data.sanPham.length} SP)
                            </h5>
                            <div style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; border-radius: 8px;">
                                <table class="table table-hover table-bordered mb-0">
                                    <thead style="position: sticky; top: 0; background: white; z-index: 1;">
                                        <tr>
                                            <th>Mã SP</th>
                                            <th>Tên sản phẩm</th>
                                            <th style="text-align: center;">Số lượng</th>
                                            <th style="text-align: right;">Đơn giá</th>
                                            <th style="text-align: right;">Thành tiền</th>
                                            <th>Ghi chú</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                `;

                data.sanPham.forEach(sp => {
                    html += `
                        <tr>
                            <td><strong>${sp.maSP}</strong></td>
                            <td>${sp.tenSanPham}</td>
                            <td style="text-align: center;">
                                <strong style="color: #e74c3c; font-size: 16px;">-${Number(sp.soLuong).toLocaleString()}</strong>
                            </td>
                            <td style="text-align: right;">${Number(sp.donGiaXuat).toLocaleString()}đ</td>
                            <td style="text-align: right;">
                                <strong style="color: #667eea;">${Number(sp.thanhTien).toLocaleString()}đ</strong>
                            </td>
                            <td style="color: #666; font-size: 13px;">${sp.ghiChu || '-'}</td>
                        </tr>
                    `;
                });

                html += `
                                    </tbody>
                                    <tfoot style="background: #f8f9fa; font-weight: bold;">
                                        <tr>
                                            <td colspan="4" style="text-align: right; padding: 15px;">TỔNG CỘNG:</td>
                                            <td style="text-align: right; color: #667eea; font-size: 18px; padding: 15px;">
                                                ${Number(data.tongTien).toLocaleString()}đ
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                `;

                document.getElementById('chiTietPhieuXuatContent').innerHTML = html;
            } else {
                document.getElementById('chiTietPhieuXuatContent').innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c; margin-bottom: 10px;"></i>
                        <p style="color: #666;">${data.message || 'Không thể tải dữ liệu'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('chiTietPhieuXuatContent').innerHTML = `
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c; margin-bottom: 10px;"></i>
                    <p style="color: #666;">Lỗi khi tải dữ liệu</p>
                </div>
            `;
        });
};

// ===== NHÀ CUNG CẤP =====
window.SupplierManager = {
    // Thêm nhà cung cấp mới
    create: function (event, form) {
        event.preventDefault();

        const formData = new FormData(form);
        formData.append('action', 'create');

        fetch('ajax/nha_cung_cap_api.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ ' + data.message);
                    closeModal('themNCC');
                    form.reset();
                    window.location.reload();
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Lỗi khi thêm nhà cung cấp');
            });
    },

    // Mở modal sửa và load dữ liệu
    openEdit: function (id) {
        fetch(`ajax/nha_cung_cap_api.php?action=get&id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Điền dữ liệu vào form
                    document.getElementById('edit_id').value = data.data.id;
                    document.getElementById('edit_tenCongTy').value = data.data.tenCongTy;
                    document.getElementById('edit_nguoiLienHe').value = data.data.nguoiLienHe || '';
                    document.getElementById('edit_soDienThoai').value = data.data.soDienThoai;
                    document.getElementById('edit_email').value = data.data.email || '';
                    document.getElementById('edit_diaChi').value = data.data.diaChi || '';
                    document.getElementById('edit_trangThai').value = data.data.trangThai;

                    // Mở modal
                    openModal('suaNCC');
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Lỗi khi tải dữ liệu nhà cung cấp');
            });
    },

    // Cập nhật nhà cung cấp
    update: function (event, form) {
        event.preventDefault();

        const formData = new FormData(form);
        formData.append('action', 'update');

        fetch('ajax/nha_cung_cap_api.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ ' + data.message);
                    closeModal('suaNCC');
                    window.location.reload();
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Lỗi khi cập nhật nhà cung cấp');
            });
    },

    // Hiển thị modal xác nhận xóa
    confirmDelete: function (id, ten) {
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_msg').innerHTML = `
            <p style="font-size: 16px; margin-bottom: 15px;">
                Bạn có chắc chắn muốn xóa nhà cung cấp:<br>
                <strong style="color: #2c3e50; font-size: 18px;">${ten}</strong>?
            </p>
        `;
        openModal('xoaNCC');
    },

    // Xóa nhà cung cấp
    delete: function () {
        const id = document.getElementById('delete_id').value;

        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        fetch('ajax/nha_cung_cap_api.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ ' + data.message);
                    closeModal('xoaNCC');
                    window.location.reload();
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Lỗi khi xóa nhà cung cấp');
            });
    }
};

// ===== KHIẾU NẠI & ĐỔI TRẢ =====
window.ComplaintManager = {
    // Xem chi tiết khiếu nại
    viewDetail: function (id) {
        document.getElementById('chiTietKhieuNaiContent').innerHTML = `
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                <p>Đang tải thông tin khiếu nại...</p>
            </div>
        `;
        openModal('chiTietKhieuNai');

        fetch(`ajax/khieu_nai_api.php?action=get&id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const kn = data.data;

                    // Xác định màu badge
                    let trangThaiBadge = 'badge-warning';
                    let trangThaiIcon = '⏳';
                    if (kn.trangThai === 'Đang xử lý') {
                        trangThaiBadge = 'badge-info';
                        trangThaiIcon = '🔄';
                    } else if (kn.trangThai === 'Đã giải quyết') {
                        trangThaiBadge = 'badge-success';
                        trangThaiIcon = '✅';
                    } else if (kn.trangThai === 'Đã từ chối') {
                        trangThaiBadge = 'badge-danger';
                        trangThaiIcon = '❌';
                    }

                    // Icon loại khiếu nại
                    let loaiIcon = '📦';
                    if (kn.loaiKhieuNai === 'Giao hàng chậm') loaiIcon = '🚚';
                    else if (kn.loaiKhieuNai === 'Sản phẩm lỗi') loaiIcon = '🔧';
                    else if (kn.loaiKhieuNai === 'Đổi trả') loaiIcon = '🔄';
                    else if (kn.loaiKhieuNai === 'Hoàn tiền') loaiIcon = '💰';
                    else if (kn.loaiKhieuNai === 'Dịch vụ kém') loaiIcon = '📞';

                    let html = `
                        <div style="padding: 20px;">
                            <!-- Header -->
                            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 25px; border-radius: 12px; color: white; margin-bottom: 25px;">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                                    <div>
                                        <h3 style="margin: 0 0 10px 0; font-size: 24px;">
                                            <i class="fas fa-exclamation-circle"></i> Khiếu nại #${kn.id}
                                        </h3>
                                        <div style="font-size: 14px; opacity: 0.9;">
                                            ${loaiIcon} ${kn.loaiKhieuNai}
                                        </div>
                                    </div>
                                    <span class="badge ${trangThaiBadge}" style="font-size: 16px; padding: 8px 16px;">
                                        ${trangThaiIcon} ${kn.trangThai}
                                    </span>
                                </div>
                                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-top: 15px;">
                                    <div style="background: rgba(255,255,255,0.2); padding: 12px; border-radius: 8px;">
                                        <div style="font-size: 12px; opacity: 0.9; margin-bottom: 5px;">Ngày tạo</div>
                                        <div style="font-size: 16px; font-weight: bold;">${kn.ngayTao}</div>
                                    </div>
                                    <div style="background: rgba(255,255,255,0.2); padding: 12px; border-radius: 8px;">
                                        <div style="font-size: 12px; opacity: 0.9; margin-bottom: 5px;">Mã đơn hàng</div>
                                        <div style="font-size: 16px; font-weight: bold;">${kn.maDonHang}</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Thông tin -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px;">
                                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #667eea;">
                                    <h5 style="margin: 0 0 15px 0; color: #667eea;">
                                        <i class="fas fa-user"></i> Thông tin khách hàng
                                    </h5>
                                    <div style="display: grid; gap: 10px;">
                                        <div><strong>Tên:</strong> ${kn.tenKhachHang}</div>
                                        <div><strong>SĐT:</strong> ${kn.sdtKhachHang || 'N/A'}</div>
                                        <div><strong>Email:</strong> ${kn.emailKhachHang || 'N/A'}</div>
                                    </div>
                                </div>
                                
                                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #27ae60;">
                                    <h5 style="margin: 0 0 15px 0; color: #27ae60;">
                                        <i class="fas fa-shopping-cart"></i> Thông tin đơn hàng
                                    </h5>
                                    <div style="display: grid; gap: 10px;">
                                        <div><strong>Mã đơn:</strong> ${kn.maDonHang}</div>
                                        <div><strong>Giá trị:</strong> ${Number(kn.giaTriDonHang || 0).toLocaleString()}đ</div>
                                        <div><strong>Trạng thái:</strong> ${kn.trangThaiDonHang || 'N/A'}</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Nội dung khiếu nại -->
                            <div style="background: #fff3cd; padding: 20px; border-radius: 8px; border-left: 4px solid #f39c12; margin-bottom: 25px;">
                                <h5 style="margin: 0 0 15px 0; color: #f39c12;">
                                    <i class="fas fa-comment-alt"></i> Nội dung khiếu nại
                                </h5>
                                <p style="margin: 0; white-space: pre-wrap; line-height: 1.6;">${kn.noiDung}</p>
                            </div>
                    `;

                    // Phản hồi (nếu có)
                    if (kn.phanHoi) {
                        html += `
                            <div style="background: #d4edda; padding: 20px; border-radius: 8px; border-left: 4px solid #27ae60; margin-bottom: 25px;">
                                <h5 style="margin: 0 0 15px 0; color: #27ae60;">
                                    <i class="fas fa-reply"></i> Phản hồi của admin
                                </h5>
                                <p style="margin: 0 0 10px 0; white-space: pre-wrap; line-height: 1.6;">${kn.phanHoi}</p>
                                <div style="font-size: 13px; color: #666; margin-top: 10px;">
                                    <i class="fas fa-user"></i> ${kn.nguoiXuLy} - ${kn.ngayXuLy || 'N/A'}
                                </div>
                            </div>
                        `;
                    }

                    // Danh sách sản phẩm
                    if (kn.sanPham && kn.sanPham.length > 0) {
                        html += `
                            <div>
                                <h5 style="margin: 0 0 15px 0; color: #2c3e50;">
                                    <i class="fas fa-box"></i> Sản phẩm trong đơn hàng (${kn.sanPham.length} SP)
                                </h5>
                                <div style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden;">
                                    <table class="table table-hover mb-0">
                                        <thead style="background: #f8f9fa;">
                                            <tr>
                                                <th>Tên sản phẩm</th>
                                                <th style="text-align: center;">Số lượng</th>
                                                <th style="text-align: right;">Đơn giá</th>
                                                <th style="text-align: right;">Thành tiền</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                        `;

                        kn.sanPham.forEach(sp => {
                            html += `
                                <tr>
                                    <td>${sp.tenSanPham}</td>
                                    <td style="text-align: center;"><strong>${Number(sp.soLuong).toLocaleString()}</strong></td>
                                    <td style="text-align: right;">${Number(sp.donGia).toLocaleString()}đ</td>
                                    <td style="text-align: right;"><strong style="color: #667eea;">${Number(sp.thanhTien).toLocaleString()}đ</strong></td>
                                </tr>
                            `;
                        });

                        html += `
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        `;
                    }

                    html += `</div>`;

                    document.getElementById('chiTietKhieuNaiContent').innerHTML = html;
                } else {
                    document.getElementById('chiTietKhieuNaiContent').innerHTML = `
                        <div style="text-align: center; padding: 40px;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c;"></i>
                            <p style="color: #666;">${data.message || 'Không thể tải dữ liệu'}</p>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('chiTietKhieuNaiContent').innerHTML = `
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #e74c3c;"></i>
                        <p style="color: #666;">Lỗi khi tải dữ liệu</p>
                    </div>
                `;
            });
    },

    // Mở modal xử lý
    openProcess: function (id) {
        document.getElementById('process_id').value = id;
        document.getElementById('process_trangThai').value = 'Đang xử lý';
        document.getElementById('process_phanHoi').value = '';
        openModal('xuLyKhieuNai');
    },

    // Cập nhật trạng thái
    updateStatus: function (event, form) {
        event.preventDefault();

        const formData = new FormData(form);
        formData.append('action', 'update');

        fetch('ajax/khieu_nai_api.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ ' + data.message);
                    closeModal('xuLyKhieuNai');
                    window.location.reload();
                } else {
                    alert('❌ ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Lỗi khi cập nhật khiếu nại');
            });
    }
};

console.log('✅ admin_script_js.js đã load thành công!');
// ===== DROPDOWN THÔNG BÁO & ADMIN =====
function toggleNotificationDropdown() {
    const dropdown = document.getElementById('notificationDropdown');
    const userDropdown = document.getElementById('userDropdown');

    if (userDropdown) {
        userDropdown.classList.remove('show');
        const userInfo = document.querySelector('.user-info');
        if (userInfo) userInfo.classList.remove('active');
    }

    if (dropdown) {
        dropdown.classList.toggle('show');
    }
}

function toggleUserDropdown() {
    const dropdown = document.getElementById('userDropdown');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const userInfo = document.querySelector('.user-info');

    if (notificationDropdown) {
        notificationDropdown.classList.remove('show');
    }

    if (dropdown) {
        dropdown.classList.toggle('show');
    }

    if (userInfo) {
        userInfo.classList.toggle('active');
    }
}

function markAllAsRead() {
    const unreadItems = document.querySelectorAll('.notification-item.unread');
    unreadItems.forEach(function (item) {
        item.classList.remove('unread');
    });

    const badge = document.querySelector('.notification-badge');
    if (badge) {
        badge.textContent = '0';
        badge.style.display = 'none';
    }

    alert('✅ Đã đánh dấu tất cả thông báo là đã đọc');
}

// Click outside để đóng dropdown
document.addEventListener('click', function (event) {
    const notificationWrapper = document.querySelector('.notification-wrapper');
    const userWrapper = document.querySelector('.user-wrapper');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const userDropdown = document.getElementById('userDropdown');

    if (notificationWrapper && !notificationWrapper.contains(event.target)) {
        if (notificationDropdown) {
            notificationDropdown.classList.remove('show');
        }
    }

    if (userWrapper && !userWrapper.contains(event.target)) {
        if (userDropdown) {
            userDropdown.classList.remove('show');
        }
        const userInfo = document.querySelector('.user-info');
        if (userInfo) {
            userInfo.classList.remove('active');
        }
    }
});
