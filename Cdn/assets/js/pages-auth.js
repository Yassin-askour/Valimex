/**
 *  Pages Authentication
 */

'use strict';
const formAuthentication = document.querySelector('#formAuthentication');

document.addEventListener('DOMContentLoaded', function (e) {
  (function () {
    // Form validation for Add new record
    if (formAuthentication) {
      const sellerRegistration = formAuthentication.hasAttribute('data-seller-registration');
      const publicAuth = formAuthentication.hasAttribute('data-public-auth');
      const requiredSellerField = {
        validators: {
          notEmpty: { message: 'Veuillez remplir tous les champs obligatoires.' }
        }
      };
      const fv = FormValidation.formValidation(formAuthentication, {
        fields: {
          ...(sellerRegistration ? {
            full_name: requiredSellerField,
            brand_name: requiredSellerField,
            phone: requiredSellerField,
            ville: requiredSellerField
          } : {}),
          username: {
            validators: {
              notEmpty: {
                message: 'Veuillez entrer le nom d\'utilisateur'
              },
              stringLength: {
                min: 6,
                message: 'Le nom d\'utilisateur doit contenir plus de 6 caractères'
              }
            }
          },
          email: {
            validators: {
              notEmpty: {
                message: 'Veuillez entrer votre email'
              },
              emailAddress: {
                message: 'Veuillez saisir une adresse e-mail valide'
              }
            }
          },
          'email-username': {
            validators: {
              notEmpty: {
                message: 'Veuillez saisir votre adresse e-mail / nom d\'utilisateur'
              },
              stringLength: {
                min: 6,
                message: 'Le nom d\'utilisateur doit contenir plus de 6 caractères'
              }
            }
          },
          password: {
            validators: {
              notEmpty: {
                message: 's\'il vous plait entrez votre mot de passe'
              },
              stringLength: {
                min: 6,
                message: 'Le mot de passe doit contenir plus de 6 caractères'
              }
            }
          },
          'confirm-password': {
            validators: {
              notEmpty: {
                message: 'Veuillez confirmer le mot de passe'
              },
              identical: {
                compare: function () {
                  return formAuthentication.querySelector('[name="password"]').value;
                },
                message: 'Le mot de passe et sa confirmation ne sont pas les mêmes'
              },
              stringLength: {
                min: 6,
                message: 'Le mot de passe doit contenir plus de 6 caractères'
              }
            }
          },
          terms: {
            validators: {
              notEmpty: {
                message: 'Veuillez accepter les termes et conditions'
              }
            }
          }
        },
        plugins: {
          trigger: new FormValidation.plugins.Trigger(),
          bootstrap5: new FormValidation.plugins.Bootstrap5({
            eleValidClass: '',
            rowSelector: '.mb-6'
          }),
          submitButton: new FormValidation.plugins.SubmitButton(),

          defaultSubmit: new FormValidation.plugins.DefaultSubmit(),
          autoFocus: new FormValidation.plugins.AutoFocus()
        },
        init: instance => {
          instance.on('plugins.message.placed', function (e) {
            if (e.element.parentElement.classList.contains('input-group')) {
              e.element.parentElement.insertAdjacentElement('afterend', e.messageElement);
            }

            if (publicAuth) {
              e.messageElement.id = e.element.id + '-error';
              const control = e.element.closest('.bootstrap-select')?.querySelector('.dropdown-toggle') ?? e.element;
              const description = control.getAttribute('aria-describedby');
              const descriptors = new Set([...(description?.split(/\s+/) ?? []), e.messageElement.id]);
              control.setAttribute('aria-describedby', [...descriptors].join(' '));
            }
          });
          if (publicAuth) {
            instance.on('core.element.validated', function (e) {
              const control = e.element.closest('.bootstrap-select')?.querySelector('.dropdown-toggle') ?? e.element;
              control.setAttribute('aria-invalid', String(!e.valid));
            });
          }
        }
      });
    }

    //  Two Steps Verification
    const numeralMask = document.querySelectorAll('.numeral-mask');

    // Verification masking
    if (numeralMask.length) {
      numeralMask.forEach(e => {
        new Cleave(e, {
          numeral: true
        });
      });
    }
  })();
});
