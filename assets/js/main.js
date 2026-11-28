// Function chuyển đổi theme và lưu trạng thái vào localStorage
function applyTheme(themeName) {
    document.documentElement.setAttribute('data-theme', themeName);
    localStorage.setItem('tde_theme', themeName);
    
    const selector = document.getElementById('themeSelector');
    if (selector) {
        selector.value = themeName;
    }
}

// Khôi phục giao diện đã chọn ngay lập tức khi tải trang
(function () {
    const savedTheme = localStorage.getItem('tde_theme') || 'light-blue';
    document.documentElement.setAttribute('data-theme', savedTheme);
    
    document.addEventListener("DOMContentLoaded", function() {
        const selector = document.getElementById('themeSelector');
        if (selector) {
            selector.value = savedTheme;
        }
    });
})();