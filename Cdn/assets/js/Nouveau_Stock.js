$(document).ready(function () {
    function formatOption(option) {
        if (!option.id) {
            return option.text;
        }
        const imageUrl = $(option.element).data("image");
        if (imageUrl) {
            const $option = $(
                `<span>
                        <img src="${imageUrl}" alt="${option.text}" style="width: 20px; height: 20px; margin-right: 8px;" />
                        ${option.text}
                    </span>`
            );
            return $option;
        }
        return option.text;
    }
    $("#select2Icons").select2({
        templateResult: formatOption,
        templateSelection: formatOption,
        escapeMarkup: function (m) {
            return m;
        },
    });
});
