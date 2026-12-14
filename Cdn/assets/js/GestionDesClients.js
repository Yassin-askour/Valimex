/**
 * DataTables Basic
 */

'use strict';

let fv, offCanvasEl;
document.addEventListener('DOMContentLoaded', function (e) {
(function () {
    const formAddNewRecord = document.getElementById('form-add-new-record');
    setTimeout(() => {
    const newRecord = document.querySelector('.create-new'),
        offCanvasElement = document.querySelector('#add-new-record');
    if (newRecord) {
        newRecord.addEventListener('click', function () {
        offCanvasEl = new bootstrap.Offcanvas(offCanvasElement);
        (offCanvasElement.querySelector('.dt-full-name').value = '');
        offCanvasEl.show();
        });
    }
    }, 200)
    // fv = FormValidation.formValidation(formAddNewRecord, {
    // fields: {
    //     nom_complet: {
    //     validators: {
    //         notEmpty: {
    //         message: 'Le nom du client est requis'
    //         }
    //     }
    //     },
    // },
    // plugins: {
    //     trigger: new FormValidation.plugins.Trigger(),
    //     bootstrap5: new FormValidation.plugins.Bootstrap5({
    //     eleValidClass: '',
    //     rowSelector: '.col-sm-12'
    //     }),
    //     submitButton: new FormValidation.plugins.SubmitButton(),
    //     autoFocus: new FormValidation.plugins.AutoFocus()
    // },
    // init: instance => {
    //     instance.on('plugins.message.placed', function (e) {
    //     if (e.element.parentElement.classList.contains('input-group')) {
    //         e.element.parentElement.insertAdjacentElement('afterend', e.messageElement);
    //     }
    //     });
    // }
    // });
    const flatpickrDate = document.querySelector('[name="basicDate"]');
    if (flatpickrDate) {
    flatpickrDate.flatpickr({
        enableTime: false,
        dateFormat: 'm/d/Y',
        onChange: function () {
        fv.revalidateField('basicDate');
        }
    });
    }
})();
});
// datatable (jquery)
$(function () {
var dt_basic_table = $('.datatables-basic'),
    dt_complex_header_table = $('.dt-complex-header'),
    dt_row_grouping_table = $('.dt-row-grouping'),
    dt_multilingual_table = $('.dt-multilingual'),
    dt_basic;
// DataTable with buttons
// --------------------------------------------------------------------
if (dt_basic_table.length) {
    dt_basic = dt_basic_table.DataTable({
    ajax: assetsPath + 'json/Client.json',
    columns: [
        { data: 'id' },
        { data: 'full_name' },
        { data: 'Email' },
        { data: 'CINE' },
        { data: 'Telephone' },
        { data: 'Telephone2' },
        { data: 'Adresse' },
        { data: 'Actions' }
    ],
    columnDefs: [
        {
        // For Responsive
        className: 'control',
        orderable: false,
        searchable: false,
        responsivePriority: 2,
        targets: 0,
        render: function (data, type, full, meta) {
            return '';
        }
        },
        {
        // Actions
        targets: -1,
        title: 'Actions',
        orderable: false,
        searchable: false,
        render: function (data, type, full, meta) {
            var fullNameEscaped = full['full_name'].replace(/'/g, "\\'");
            return (
            '<div class="d-inline-block">' +
            '<a href="javascript:;" class="btn btn-sm btn-text-secondary rounded-pill btn-icon dropdown-toggle hide-arrow" data-bs-toggle="dropdown"><i class="ti ti-dots-vertical ti-md"></i></a>' +
            '<ul class="dropdown-menu dropdown-menu-end m-0">' +
            '<li><a href="ClientDetails?id=' + full['id'] + '" class="dropdown-item">Details</a></li>' +
            '<div class="dropdown-divider"></div>' +
            '<li><a onclick="ShowPopUp(' + full['id'] + ', \'' + fullNameEscaped + '\')" class="dropdown-item text-danger" style="cursor: pointer;">Archive</a></li>' +
            '</ul>' +
            '</div>' +
            '<a href="ModifierClient?id=' + full['id'] + '" class="btn btn-sm btn-text-secondary rounded-pill btn-icon item-edit"><i class="ti ti-pencil ti-md"></i></a>'
            );
        }
        }
    ],
    order: [[0, 'desc']],
    dom: '<"card-header flex-column flex-md-row"<"head-label text-center"><"dt-action-buttons text-end pt-6 pt-md-0"B>><"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end mt-n6 mt-md-0"f>>t<"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
    displayLength: 10,
    lengthMenu: [10, 25, 50, 75, 100, 500],
    language: {
        paginate: {
        next: '<i class="ti ti-chevron-right ti-sm"></i>',
        previous: '<i class="ti ti-chevron-left ti-sm"></i>'
        }
    },
    buttons: [
        {
        extend: 'collection',
        className: 'btn btn-label-primary dropdown-toggle me-4 waves-effect waves-light border-none',
        text: '<i class="ti ti-file-export ti-xs me-sm-1"></i> <span class="d-none d-sm-inline-block">Exporter</span>',
        buttons: [
            {
            extend: 'print',
            text: '<i class="ti ti-printer me-1" ></i>Imprimer',
            className: 'dropdown-item',
            exportOptions: {
                columns: [1, 2, 3, 4, 5, 6],
                // prevent avatar to be display
                format: {
                body: function (inner, coldex, rowdex) {
                    if (inner.length <= 0) return inner;
                    var el = $.parseHTML(inner);
                    var result = '';
                    $.each(el, function (index, item) {
                    if (item.classList !== undefined && item.classList.contains('user-name')) {
                        result = result + item.lastChild.firstChild.textContent;
                    } else if (item.innerText === undefined) {
                        result = result + item.textContent;
                    } else result = result + item.innerText;
                    });
                    return result;
                }
                }
            },
            customize: function (win) {
                //customize print view for dark
                $(win.document.body)
                .css('color', config.colors.headingColor)
                .css('border-color', config.colors.borderColor)
                .css('background-color', config.colors.bodyBg);
                $(win.document.body)
                .find('table')
                .addClass('compact')
                .css('color', 'inherit')
                .css('border-color', 'inherit')
                .css('background-color', 'inherit');
            }
            },
            {
            extend: 'csv',
            text: '<i class="ti ti-file-text me-1" ></i>Csv',
            className: 'dropdown-item',
            exportOptions: {
                columns: [1, 2, 3, 4, 5, 6],
                // prevent avatar to be display
                format: {
                body: function (inner, coldex, rowdex) {
                    if (inner.length <= 0) return inner;
                    var el = $.parseHTML(inner);
                    var result = '';
                    $.each(el, function (index, item) {
                    if (item.classList !== undefined && item.classList.contains('user-name')) {
                        result = result + item.lastChild.firstChild.textContent;
                    } else if (item.innerText === undefined) {
                        result = result + item.textContent;
                    } else result = result + item.innerText;
                    });
                    return result;
                }
                }
            }
            },
            {
            extend: 'excel',
            text: '<i class="ti ti-file-spreadsheet me-1"></i>Excel',
            className: 'dropdown-item',
            exportOptions: {
                columns: [1, 2, 3, 4, 5, 6],
                // prevent avatar to be display
                format: {
                body: function (inner, coldex, rowdex) {
                    if (inner.length <= 0) return inner;
                    var el = $.parseHTML(inner);
                    var result = '';
                    $.each(el, function (index, item) {
                    if (item.classList !== undefined && item.classList.contains('user-name')) {
                        result = result + item.lastChild.firstChild.textContent;
                    } else if (item.innerText === undefined) {
                        result = result + item.textContent;
                    } else result = result + item.innerText;
                    });
                    return result;
                }
                }
            }
            },
            {
            extend: 'pdf',
            text: '<i class="ti ti-file-description me-1"></i>Pdf',
            className: 'dropdown-item',
            exportOptions: {
                columns: [1, 2, 3, 4, 5, 6],
                // prevent avatar to be display
                format: {
                body: function (inner, coldex, rowdex) {
                    if (inner.length <= 0) return inner;
                    var el = $.parseHTML(inner);
                    var result = '';
                    $.each(el, function (index, item) {
                    if (item.classList !== undefined && item.classList.contains('user-name')) {
                        result = result + item.lastChild.firstChild.textContent;
                    } else if (item.innerText === undefined) {
                        result = result + item.textContent;
                    } else result = result + item.innerText;
                    });
                    return result;
                }
                }
            }
            },
            {
            extend: 'copy',
            text: '<i class="ti ti-copy me-1" ></i>Copie',
            className: 'dropdown-item',
            exportOptions: {
                columns: [1, 2, 3, 4, 5, 6],
                // prevent avatar to be display
                format: {
                body: function (inner, coldex, rowdex) {
                    if (inner.length <= 0) return inner;
                    var el = $.parseHTML(inner);
                    var result = '';
                    $.each(el, function (index, item) {
                    if (item.classList !== undefined && item.classList.contains('user-name')) {
                        result = result + item.lastChild.firstChild.textContent;
                    } else if (item.innerText === undefined) {
                        result = result + item.textContent;
                    } else result = result + item.innerText;
                    });
                    return result;
                }
                }
            }
            }
        ]
        },
        {
        text: '<i class="ti ti-plus me-sm-1"></i> <span class="d-none d-sm-inline-block">Nouvelle Client</span>',
        className: 'create-new btn btn-primary waves-effect waves-light'
        }
    ],
    responsive: {
        details: {
        display: $.fn.dataTable.Responsive.display.modal({
            header: function (row) {
            var data = row.data();
            return 'Details of ' + data['full_name'];
            }
        }),
        type: 'column',
        renderer: function (api, rowIdx, columns) {
            var data = $.map(columns, function (col, i) {
            return col.title !== '' // ? Do not show row in modal popup if title is blank (for check box)
                ? '<tr data-dt-row="' +
                    col.rowIndex +
                    '" data-dt-column="' +
                    col.columnIndex +
                    '">' +
                    '<td>' +
                    col.title +
                    ':' +
                    '</td> ' +
                    '<td>' +
                    col.data +
                    '</td>' +
                    '</tr>'
                : '';
            }).join('');

            return data ? $('<table class="table"/><tbody />').append(data) : false;
        }
        }
    },
    initComplete: function (settings, json) {
        $('.card-header').after('<hr class="my-0">');
    }
    });
    $('div.head-label').html('<h5 class="card-title mb-0">Gestion Des Clients</h5>');
}


// Delete Record
$('.datatables-basic tbody').on('click', '.delete-record', function () {
    dt_basic.row($(this).parents('tr')).remove().draw();
});
// Filter form control to default size
// ? setTimeout used for multilingual table initialization
setTimeout(() => {
    $('.dataTables_filter .form-control').removeClass('form-control-sm');
    $('.dataTables_length .form-select').removeClass('form-select-sm');
}, 300);
});
