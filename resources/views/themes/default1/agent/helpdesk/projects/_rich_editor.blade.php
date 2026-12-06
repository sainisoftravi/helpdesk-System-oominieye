<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && jQuery.fn.summernote) {
        jQuery('.project-rich-editor').summernote({
            height: 160,
            tabsize: 2,
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']]
            ]
        });
    }
});
</script>
