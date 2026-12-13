@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('assets/bundles/datatables/datatables.min.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/bundles/datatables/DataTables-1.10.16/css/dataTables.bootstrap4.min.css') }}">
    @endpush

    @push('modals')
        @include('partials.action-confirm-modal')
    @endpush

    @push('scripts')
        <script src="{{ asset('assets/bundles/datatables/datatables.min.js') }}"></script>
        <script src="{{ asset('assets/bundles/datatables/DataTables-1.10.16/js/dataTables.bootstrap4.min.js') }}"></script>
        <script>
            (function () {
                window.vdduDataTableLanguage = {
                    processing: 'Chargement...',
                    search: 'Recherche',
                    lengthMenu: 'Afficher _MENU_ lignes',
                    info: 'Affichage de _START_ a _END_ sur _TOTAL_ lignes',
                    infoEmpty: 'Aucune ligne a afficher',
                    infoFiltered: '(filtre sur _MAX_ lignes)',
                    loadingRecords: 'Chargement...',
                    zeroRecords: 'Aucun resultat trouve',
                    emptyTable: 'Aucune donnee disponible',
                    paginate: {
                        first: 'Premier',
                        previous: 'Precedent',
                        next: 'Suivant',
                        last: 'Dernier'
                    }
                };

                var modalState = null;
                var buttonVariants = [
                    'btn-primary',
                    'btn-secondary',
                    'btn-success',
                    'btn-danger',
                    'btn-warning',
                    'btn-info',
                    'btn-light',
                    'btn-dark'
                ];

                function modalElements() {
                    return {
                        modal: $('#vddu-action-confirm-modal'),
                        title: $('#vddu-action-confirm-modal-title'),
                        message: $('#vddu-action-confirm-modal-message'),
                        motifGroup: $('#vddu-action-confirm-modal-motif-group'),
                        motif: $('#vddu-action-confirm-modal-motif'),
                        motifError: $('#vddu-action-confirm-modal-motif-error'),
                        submit: $('#vddu-action-confirm-modal-submit')
                    };
                }

                function buttonVariant($button, fallback) {
                    var variant = fallback || 'btn-primary';

                    buttonVariants.forEach(function (className) {
                        if ($button.hasClass(className)) {
                            variant = className;
                        }
                    });

                    return variant;
                }

                function configureSubmitButton($submit, variant, label) {
                    buttonVariants.forEach(function (className) {
                        $submit.removeClass(className);
                    });

                    $submit
                        .addClass(variant || 'btn-primary')
                        .prop('disabled', false)
                        .text(label || 'Confirmer');
                }

                function openActionModal(options) {
                    var elements = modalElements();

                    modalState = options;

                    elements.title.text(options.title || 'Confirmer l\'action');
                    elements.message.text(options.message || 'Confirmez-vous cette action ?');
                    elements.motif.val('');
                    elements.motifError.addClass('d-none');
                    elements.motifGroup.toggleClass('d-none', !options.requiresMotif);
                    configureSubmitButton(elements.submit, options.buttonVariant, options.buttonLabel);

                    elements.modal.modal('show');

                    if (options.requiresMotif) {
                        elements.modal.one('shown.bs.modal', function () {
                            elements.motif.trigger('focus');
                        });
                    }
                }

                function syncReturnUrl($form) {
                    var $field = $form.find('[name="return_url"]').first();

                    if (!$field.length) {
                        return;
                    }

                    if (typeof window.vdduReturnUrlForForm === 'function') {
                        $field.val(window.vdduReturnUrlForForm($form));
                        return;
                    }

                    if (typeof window.vdduUsersReturnUrlForForm === 'function') {
                        $field.val(window.vdduUsersReturnUrlForForm($form));
                        return;
                    }

                    $field.val(window.location.pathname + window.location.search);
                }

                function submitDatatableForm($form, $button, callbacks) {
                    var originalText = $button.text();

                    callbacks = callbacks || {};
                    syncReturnUrl($form);
                    $button.prop('disabled', true).text('Traitement...');

                    $.ajax({
                        method: $form.attr('method') || 'POST',
                        url: $form.attr('action'),
                        data: $form.serialize(),
                        headers: {
                            Accept: 'application/json'
                        }
                    })
                        .done(function () {
                            var table = $form.closest('table').DataTable();
                            table.ajax.reload(null, false);

                            if (callbacks.done) {
                                callbacks.done();
                            }
                        })
                        .fail(function (xhr) {
                            var message = 'Action impossible. Veuillez reessayer.';

                            if (xhr.responseJSON) {
                                if (xhr.responseJSON.message) {
                                    message = xhr.responseJSON.message;
                                }

                                if (xhr.responseJSON.errors) {
                                    var firstField = Object.keys(xhr.responseJSON.errors)[0];
                                    if (firstField) {
                                        message = xhr.responseJSON.errors[firstField][0];
                                    }
                                }
                            }

                            window.alert(message);
                        })
                        .always(function () {
                            $button.prop('disabled', false).text(originalText);

                            if (callbacks.always) {
                                callbacks.always();
                            }
                        });
                }

                $(document).on('submit', '.js-datatable-transition-form', function (event) {
                    event.preventDefault();

                    var $form = $(this);
                    var $button = $form.find('[type="submit"]').first();
                    var requiresMotif = $form.hasClass('js-datatable-reject-form');
                    var confirmMessage = $form.data('confirm');

                    if (requiresMotif || confirmMessage) {
                        var diplome = $form.data('diplome');

                        openActionModal({
                            type: 'datatable',
                            form: $form,
                            sourceButton: $button,
                            requiresMotif: requiresMotif,
                            title: $form.data('confirmTitle') || (requiresMotif ? 'Motif de rejet' : 'Confirmer l\'action'),
                            message: $form.data('confirmMessage') || confirmMessage || ('Indiquez le motif du renvoi pour le diplome ' + diplome + '.'),
                            buttonLabel: $form.data('confirmButton') || $button.text(),
                            buttonVariant: $form.data('confirmVariant') || buttonVariant($button)
                        });

                        return false;
                    }

                    submitDatatableForm($form, $button);

                    return false;
                });

                $(document).on('submit', '.js-confirm-submit-form', function (event) {
                    event.preventDefault();

                    var $form = $(this);
                    var $button = $form.find('[type="submit"]').first();

                    syncReturnUrl($form);

                    openActionModal({
                        type: 'submit',
                        form: $form,
                        sourceButton: $button,
                        requiresMotif: false,
                        title: $form.data('confirmTitle') || 'Confirmer l\'action',
                        message: $form.data('confirm') || 'Confirmez-vous cette action ?',
                        buttonLabel: $form.data('confirmButton') || $button.text(),
                        buttonVariant: $form.data('confirmVariant') || buttonVariant($button)
                    });

                    return false;
                });

                $('#vddu-action-confirm-modal-submit').on('click', function () {
                    if (!modalState) {
                        return;
                    }

                    var elements = modalElements();
                    var state = modalState;

                    if (state.requiresMotif) {
                        var motif = $.trim(elements.motif.val());

                        if (!motif) {
                            elements.motifError.removeClass('d-none');
                            elements.motif.trigger('focus');
                            return;
                        }

                        state.form.find('[name="motif_rejet"]').val(motif);
                    }

                    if (state.type === 'datatable') {
                        var originalModalText = elements.submit.text();

                        elements.submit.prop('disabled', true).text('Traitement...');
                        submitDatatableForm(state.form, state.sourceButton, {
                            done: function () {
                                elements.modal.modal('hide');
                            },
                            always: function () {
                                elements.submit.prop('disabled', false).text(originalModalText);
                            }
                        });

                        return;
                    }

                    elements.submit.prop('disabled', true).text('Traitement...');
                    syncReturnUrl(state.form);
                    state.form.get(0).submit();
                });

                $('#vddu-action-confirm-modal').on('hidden.bs.modal', function () {
                    var elements = modalElements();

                    modalState = null;
                    elements.motif.val('');
                    elements.motifError.addClass('d-none');
                    elements.submit.prop('disabled', false).text('Confirmer');
                });
            })();
        </script>
    @endpush
@endonce
