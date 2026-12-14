$(".selectpicker").selectpicker();
(function () {
    //------------------------------------------------------
    const TagifyUserListEl = document.querySelector("#TagifyUserList");
    function tagTemplate(tagData) {
        return `
                <tag title="${tagData.title}"
                contenteditable='false'
                spellcheck='false'
                tabIndex="-1"
                class="${this.settings.classNames.tag} ${
            tagData.class ? tagData.class : ""
        }"
                ${this.getAttributes(tagData)}
                >
                <x title='' class='tagify__tag__removeBtn' role='button' aria-label='remove tag'></x>
                <div>
                    <div class='tagify__tag__avatar-wrap'>
                    <img onerror="this.style.visibility='hidden'" src="<?= Cdn_URL_ ?>doc/Articles/${
                        tagData.avatar
                    }">
                    </div>
                    <span class='tagify__tag-text'>${tagData.Stock_Id}</span>
                </div>
                </tag>
            `;
    }

    function suggestionItemTemplate(tagData) {
        return `
                <div ${this.getAttributes(tagData)}
                class='tagify__dropdown__item align-items-center ${
                    tagData.class ? tagData.class : ""
                }'
                tabindex="0"
                role="option"
                >
                ${
                    tagData.avatar
                        ? `<div class='tagify__dropdown__item__avatar-wrap'>
                    <img onerror="this.style.visibility='hidden'" src="<?= Cdn_URL_ ?>doc/Articles/${tagData.avatar}">
                    </div>`
                        : ""
                }
                <div class="fw-medium">${tagData.Stock_Id}</div>
                <span>${tagData.name} | Quantité : ${tagData.Quantite}</span>
                </div>
            `;
    }

    function dropdownHeaderTemplate(suggestions) {
        return `
                <div class="${this.settings.classNames.dropdownItem} ${
            this.settings.classNames.dropdownItem
        }__addAll">
                    <strong>${
                        this.value.length ? `Add Remaining` : "Add All"
                    }</strong>
                    <span>${suggestions.length} Stock</span>
                </div>
            `;
    }

    let TagifyUserList = new Tagify(TagifyUserListEl, {
        tagTextProp: "ColiId",
        enforceWhitelist: true,
        skipInvalid: true,
        dropdown: {
            closeOnSelect: false,
            enabled: 0,
            classname: "users-list",
            searchKeys: ["name", "Stock_Id"],
        },
        templates: {
            tag: tagTemplate,
            dropdownItem: suggestionItemTemplate,
            dropdownHeader: dropdownHeaderTemplate,
        },
        whitelist: usersList,
    });

    TagifyUserList.on("dropdown:select", onSelectSuggestion).on(
        "edit:start",
        onEditStart
    );

    function onSelectSuggestion(e) {
        if (
            e.detail.elm.classList.contains(
                `${TagifyUserList.settings.classNames.dropdownItem}__addAll`
            )
        )
            TagifyUserList.dropdown.selectAll();
    }

    function onEditStart({ detail: { tag, data } }) {
        TagifyUserList.setTagTextNode(tag, `${data.ColiId} <${data.ville}>`);
    }
})();
