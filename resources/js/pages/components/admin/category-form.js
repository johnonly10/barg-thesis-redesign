$(function() {
    // Image preview on file selection
    $("#myFile").on("change", function(e) {
        const [file] = this.files;
        if (file) {
            $("#imgpreview img").attr('src', URL.createObjectURL(file));
            $("#imgpreview").show();
            $("#imgpreview").css('position', 'relative');
            $("#remove-btn").show();
        }
    });

    // Remove image preview
    $("#remove-btn").on("click", function() {
        $("#imgpreview").hide();
        $("#imgpreview img").attr('src', '');
        $("#myFile").val('');
        $(this).hide();
    });
});
