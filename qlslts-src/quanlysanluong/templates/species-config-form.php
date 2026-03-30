<?php if ( ! defined('ABSPATH') ) exit; ?>
<div class="wrap">
    <h1 class="wp-heading-inline">🧬 Quản lý Danh mục Loài Thủy Sản</h1>
<hr class="wp-header-end">

<div class="qlslts-filter-bar" style="margin: 20px 0; display: flex; gap: 15px; align-items: center; background: #fff; padding: 15px; border: 1px solid #ccd0d4; border-radius: 4px;">
    <strong>🔍 Tìm kiếm nhanh:</strong>
    <input type="text" id="qlslts-search-input" placeholder="Nhập tên loài hoặc mã TCTS_code..." style="width: 350px; height: 35px;">
    <span id="search-count-info" style="font-style: italic; color: #666;"></span>
</div>

    <div class="notice notice-info" style="margin:20px 0; padding:15px; border-left: 4px solid #2271b1;">
    <form method="post" enctype="multipart/form-data">
        <?php wp_nonce_field('qlslts_import_species', 'import_nonce'); ?>
        <strong>Nhập file (.csv):</strong> 
        <input type="file" name="species_csv" accept=".csv">
        <input type="submit" name="submit_import" class="button button-secondary" value="📥 Nhập/Cập nhật">
        
        <?php wp_nonce_field('qlslts_export_species', 'export_nonce'); ?>
        <input type="submit" name="submit_export" class="button button-link" value="📤 Xuất CSV" style="margin-left:20px; text-decoration:none;">
    </form>
</div>

    <style>
        /* Kích thước Modal 900x800 theo yêu cầu */
        #qlslts-image-modal { display:none; position:fixed; z-index:99999; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.85); justify-content:center; align-items:center; }
.modal-content-img { 
    width:auto; height:auto; 
    max-width:min(900px, 95vw); 
    max-height:min(800px, 95vh); 
    object-fit:contain; border-radius:4px; box-shadow: 0 0 20px rgba(255,255,255,0.2); cursor:zoom-out; 
}
/* Thiết lập ảnh xem trước nhỏ gọn 30x30 */
.img-preview {
    width: 60px !important;
    height: 60px !important;
    object-fit: cover;
    border-radius: 3px;
    cursor: zoom-in; /* Đổi icon chuột thành kính lúp để báo hiệu xem được ảnh to */
    border: 1px solid #ddd;
}
/* Khung chứa ảnh để đặt icon ở góc */
.img-container {
    position: relative;
    display: inline-block;
    width: 60px;
    height: 60px;
}
/* Biểu tượng thay đổi ảnh nhỏ ở góc */
.change-img-icon {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #2271b1;
    color: #fff;
    border-radius: 50%;
    width: 16px;
    height: 16px;
    font-size: 10px;
    line-height: 16px;
    text-align: center;
    cursor: pointer;
    border: 1px solid #fff;
    box-shadow: 0 0 2px rgba(0,0,0,0.3);
    display: flex;
    justify-content: center;
    align-items: center;
}
.change-img-icon:hover { background: #135e96; }
/* CSS Phân trang */
#qlslts-pagination { margin: 20px 0; display: flex; gap: 5px; flex-wrap: wrap; }
.page-node { padding: 5px 12px; border: 1px solid #ccc; background: #fff; cursor: pointer; border-radius: 3px; }
.page-node:hover { background: #f0f0f0; }
.page-node.active { background: #2271b1; color: #fff; border-color: #2271b1; }
    </style>

    <form method="post">
        <?php wp_nonce_field('qlslts_save_species', 'species_nonce'); ?>
        <table class="wp-list-table widefat fixed striped" id="table-species">
    <thead>
        <tr>
            <th style="width:40px; text-align:center;">TT</th>
            <th style="width:140px;">Hình ảnh</th>
            <th>Tên Việt Nam</th>
            <th>Tên Khoa học</th>
            <th style="width:120px;">TCTS_code</th>
            <th style="width:100px;">Code</th>
            <th style="width:40px; text-align:center;">Xóa</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($current_data)) : foreach ($current_data as $index => $item) : $img = $item['image'] ?? ''; ?>
        <tr>
            <td style="text-align:center; font-weight:bold;"><?php echo $index + 1; ?></td>
            <td>
                <div style="display:flex; align-items:center; gap:8px;">
    <div class="img-container" id="cont-<?php echo $index; ?>" style="display:<?php echo $img ? 'block' : 'none'; ?>;">
        <img src="<?php echo esc_url($img); ?>" class="img-preview" id="prev-<?php echo $index; ?>">
        <div class="change-img-icon upload-btn" data-id="<?php echo $index; ?>" title="Thay đổi ảnh">✎</div>
    </div>
    <input type="hidden" name="species[<?php echo $index; ?>][image]" id="input-<?php echo $index; ?>" value="<?php echo esc_url($img); ?>">
    <button type="button" class="button button-small upload-btn" data-id="<?php echo $index; ?>" style="display:<?php echo $img ? 'none' : 'inline-block'; ?>;">Ảnh</button>
</div>
            </td>
            <td><input type="text" name="species[<?php echo $index; ?>][name]" value="<?php echo esc_attr($item['name']); ?>" required style="width:100%"></td>
            <td><input type="text" name="species[<?php echo $index; ?>][scientific_name]" value="<?php echo esc_attr($item['scientific_name'] ?? ''); ?>" style="width:100%; font-style:italic;"></td>
            <td><input type="text" name="species[<?php echo $index; ?>][tcts_code]" value="<?php echo esc_attr($item['tcts_code'] ?? ''); ?>" style="width:100%"></td>
            <td><input type="text" name="species[<?php echo $index; ?>][code]" value="<?php echo esc_attr($item['code'] ?? ''); ?>" style="width:100%"></td>
            <td style="text-align:center;"><a class="btn-remove-row" style="cursor:pointer; font-size:18px; color:#d63638;">&times;</a></td>
        </tr>
        <?php endforeach; endif; ?>
    </tbody>
</table>
        <div style="margin-top:20px;">
            <div id="qlslts-pagination"></div> <button type="button" class="button" id="btn-add-row">+ Thêm dòng mới</button>
            <input type="submit" name="submit_species" class="button button-primary" value="💾 Lưu lại danh mục">
        </div>
    </form>
</div>

<div id="qlslts-image-modal"><img class="modal-content-img" id="img-in-modal"></div>

<script>
jQuery(document).ready(function($){
    const itemsPerPage = 15;
    let currentPage = 1;

    function renderTable() {
        const searchTerm = $('#qlslts-search-input').val().toLowerCase();
        const rows = $('#table-species tbody tr');
        let visibleRows = [];

        // 1. Logic Tìm kiếm: Kiểm tra cột Tên (index 2) và TCTS_code (index 4)
        rows.each(function() {
            const row = $(this);
            const name = row.find('input[name*="[name]"]').val().toLowerCase();
            const tcts = row.find('input[name*="[tcts_code]"]').val().toLowerCase();
            
            if (name.includes(searchTerm) || tcts.includes(searchTerm)) {
                visibleRows.push(row);
                row.hide(); // Tạm thời ẩn tất cả
            } else {
                row.hide();
            }
        });

        // Cập nhật thông báo số lượng tìm thấy
        $('#search-count-info').text('Tìm thấy ' + visibleRows.length + ' loài');

        // 2. Logic Phân trang
        const totalPages = Math.ceil(visibleRows.length / itemsPerPage);
        if (currentPage > totalPages) currentPage = totalPages || 1;

        const start = (currentPage - 1) * itemsPerPage;
        const end = start + itemsPerPage;

        // Hiển thị các dòng thuộc trang hiện tại
        visibleRows.slice(start, end).forEach(row => row.show());

        // 3. Vẽ nút phân trang
        const paginContainer = $('#qlslts-pagination');
        paginContainer.empty();
        
        if (totalPages > 1) {
            for (let i = 1; i <= totalPages; i++) {
                const btn = $('<button type="button" class="page-node">' + i + '</button>');
                if (i === currentPage) btn.addClass('active');
                btn.click(function() {
                    currentPage = i;
                    renderTable();
                    $('html, body').animate({ scrollTop: $('#table-species').offset().top - 100 }, 200);
                });
                paginContainer.append(btn);
            }
        }
    }

    // Sự kiện khi gõ tìm kiếm
    $('#qlslts-search-input').on('input', function() {
        currentPage = 1;
        renderTable();
    });

    // Thêm dòng mới (Dòng mới sẽ luôn hiển thị để nhập liệu)
    $('#btn-add-row').click(function(){
        var idx = $('#table-species tbody tr').length;
        var html = `<tr>
            <td style="text-align:center; font-weight:bold;">${idx + 1}</td>
            <td>
    <div style="display:flex; align-items:center; gap:8px;">
        <div class="img-container" id="cont-${idx}" style="display:none;">
            <img src="" class="img-preview" id="prev-${idx}">
            <div class="change-img-icon upload-btn" data-id="${idx}" title="Thay đổi ảnh">✎</div>
        </div>
        <input type="hidden" name="species[${idx}][image]" id="input-${idx}">
        <button type="button" class="button button-small upload-btn" data-id="${idx}" style="display:inline-block;">Chọn ảnh</button>
    </div>
</td>
            <td><input type="text" name="species[${idx}][name]" required style="width:100%"></td>
            <td><input type="text" name="species[${idx}][scientific_name]" style="width:100%; font-style:italic;"></td>
            <td><input type="text" name="species[${idx}][tcts_code]" style="width:100%"></td>
            <td><input type="text" name="species[${idx}][code]" style="width:100%"></td>
            <td style="text-align:center;"><a class="btn-remove-row" style="cursor:pointer; font-size:18px; color:#d63638;">&times;</a></td>
        </tr>`;
        $('#table-species tbody').append(html);
        // Khi thêm dòng mới, nên nhảy đến trang cuối cùng hoặc xóa tìm kiếm để thấy dòng đó
        renderTable();
    });

    // Xóa dòng
    $(document).on('click', '.btn-remove-row', function(){ 
        $(this).closest('tr').remove(); 
        renderTable();
    });

    // 1. Click vào ảnh để xem ảnh to (Modal)
$(document).on('click', '.img-preview', function(){ 
    $('#img-in-modal').attr('src', $(this).attr('src')); 
    $('#qlslts-image-modal').css('display', 'flex'); 
});

// 2. Click vào Nút "Ảnh" hoặc Biểu tượng "✎" ở góc để đổi ảnh
$(document).on('click', '.upload-btn', function(e){
    e.preventDefault(); 
    var id = $(this).data('id');

    var uploader = wp.media({ 
        title: 'Chọn ảnh loài thủy sản', 
        button: { text: 'Sử dụng ảnh này' }, 
        multiple: false 
    }).on('select', function() {
        var attachment = uploader.state().get('selection').first().toJSON();
        
        // Cập nhật ảnh đại diện
        $('#prev-' + id).attr('src', attachment.url);
        // Hiện khung chứa ảnh
        $('#cont-' + id).show();
        // Cập nhật giá trị lưu trữ
        $('#input-' + id).val(attachment.url);
        
        // Ẩn nút "Ảnh" gốc (chỉ còn lại icon ✎ ở góc ảnh)
        $('button.upload-btn[data-id="' + id + '"]').hide();
    }).open();
});

// 3. Logic đóng ảnh phóng to (Modal) khi click vào vùng ảnh hoặc nền đen
$(document).on('click', '#qlslts-image-modal', function(){ 
    $(this).hide(); 
});

    // Khởi chạy lần đầu
    renderTable();
});
</script>