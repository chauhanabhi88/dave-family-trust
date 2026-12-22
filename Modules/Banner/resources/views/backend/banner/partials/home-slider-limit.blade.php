{{-- The home-slider group has its own upload rule (HomeSlider), so the browser check, the note and
     the file picker follow the selected group. Other groups keep the Banner settings. --}}
<script>
    var homeSliderGroupId = @js((string) $homeSliderGroupId);
    var homeSliderMaxMb = @js(intdiv(\Modules\Banner\Support\HomeSlider::MAX_KB, 1024));

    var isHomeSliderSelected = function () {
        return homeSliderGroupId !== '' && jQuery('#banner_group').val() === homeSliderGroupId;
    };

    var bannerMaxImageSize = function () {
        return isHomeSliderSelected() ? homeSliderMaxMb : @js((string) settings('banner', 'max_upload_size'));
    };

    jQuery(function () {
        var input = jQuery('#bannerInputFile');
        var label = jQuery('label.custom-file-label');
        var accept = input.attr('accept');
        var placeholder = label.text();

        var apply = function () {
            var slider = isHomeSliderSelected();
            jQuery('.js-banner-image-note').toggle(!slider);
            input.attr('accept', slider ? '.jpg,.jpeg,.png,.webp' : accept);

            if (!input.val()) {
                label.text(slider ? 'Choose file (< ' + homeSliderMaxMb + 'MB)' : placeholder);
            }
        };

        jQuery('#banner_group').on('change', apply);
        apply();
    });
</script>
