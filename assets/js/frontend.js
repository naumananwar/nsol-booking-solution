(function($) {
    'use strict';

    if (typeof window.nsolBooking === 'undefined' || !window.nsolBooking.ajaxUrl) {
        return;
    }

    var nsol = window.nsolBooking;

    var app = {
        currentStep: 0,
        selectedService: null,
        selectedStaff: null,
        selectedLocation: null,
        selectedDate: null,
        selectedSlot: null,
        totalAmount: 0,
        discountAmount: 0,
        servicePrice: 0,

        init: function() {
            var $wrap = $('.nsol-booking-wrap');
            if (!$wrap.length) return;

            this.wrap = $wrap;
            this.loadServices();
            this.bindEvents();

            this.showStep(0);
        },

        bindEvents: function() {
            var self = this;

            $('.nsol-next-btn').on('click', function() {
                self.nextStep();
            });

            $('.nsol-prev-btn').on('click', function() {
                self.prevStep();
            });

            $(document).on('click', '.nsol-service-card', function() {
                $('.nsol-service-card').removeClass('selected');
                $(this).addClass('selected');
                self.selectedService = parseInt($(this).data('id'));
                self.servicePrice = parseFloat($(this).data('price')) || 0;
                self.totalAmount = self.servicePrice;
                self.selectedStaff = null;
                self.selectedSlot = null;
                self.loadStaff();
                self.loadLocations();
            });

            $(document).on('change', '.nsol-staff-select', function() {
                self.selectedStaff = parseInt($(this).val()) || 0;
                self.selectedSlot = null;
            });

            $(document).on('change', '.nsol-location-select', function() {
                self.selectedLocation = parseInt($(this).val()) || 0;
            });

            $(document).on('click', '.nsol-time-slot:not(.unavailable)', function() {
                $('.nsol-time-slot').removeClass('selected');
                $(this).addClass('selected');
                self.selectedSlot = {
                    start: $(this).data('start'),
                    end: $(this).data('end'),
                    staff_id: parseInt($(this).data('staff')),
                    price: parseFloat($(this).data('price')) || self.servicePrice,
                    time: $(this).data('time')
                };
                self.totalAmount = self.selectedSlot.price;
            });

            $('.nsol-coupon-apply').on('click', function() {
                self.applyCoupon();
            });

            $('.nsol-submit-btn').on('click', function() {
                self.submitBooking();
            });

            $(document).on('click', '.nsol-cancel-booking', function() {
                if (confirm(nsol.i18n.confirmDelete || 'Are you sure you want to cancel this booking?')) {
                    self.cancelBooking($(this).data('id'));
                }
            });
        },

        showStep: function(index) {
            var $steps = this.wrap.find('.nsol-form-step');
            $steps.hide();
            $steps.eq(index).fadeIn(200);
            this.currentStep = index;

            $('.nsol-prev-btn').toggle(index > 0);
            $('.nsol-next-btn').toggle(index < $steps.length - 1);

            this.updateProgress(index);

            if (index === $steps.length - 1) {
                this.showSummary();
            }
        },

        updateProgress: function(index) {
            var maxProgress = this.wrap.find('.nsol-form-step').length - 1;
            var progressSteps = this.wrap.find('.nsol-progress-step');
            var stepMap = [0, 1, 2, 3, 4, 4];
            var mapped = stepMap[index] !== undefined ? stepMap[index] : index;

            progressSteps.removeClass('active completed');
            progressSteps.each(function(i) {
                if (i < mapped) {
                    $(this).addClass('completed');
                } else if (i === mapped) {
                    $(this).addClass('active');
                }
            });
        },

        nextStep: function() {
            var $steps = this.wrap.find('.nsol-form-step');
            var totalSteps = $steps.length;

            if (this.currentStep === 0 && !this.selectedService) {
                this.showMessage('error', nsol.i18n.selectService || 'Please select a service.');
                return;
            }
            if (this.currentStep === 3 && !this.selectedSlot) {
                this.showMessage('error', nsol.i18n.selectTime || 'Please select a time slot.');
                return;
            }
            if (this.currentStep === 4) {
                var name = $('[name="nsol_customer_name"]').val().trim();
                var email = $('[name="nsol_customer_email"]').val().trim();
                if (!name) {
                    this.showMessage('error', nsol.i18n.enterName || 'Please enter your name.');
                    return;
                }
                if (!email) {
                    this.showMessage('error', nsol.i18n.enterEmail || 'Please enter your email.');
                    return;
                }
                if (!this.isValidEmail(email)) {
                    this.showMessage('error', nsol.i18n.invalidEmail || 'Please enter a valid email address.');
                    return;
                }
            }

            this.showMessage('', '');
            if (this.currentStep < totalSteps - 1) {
                this.showStep(this.currentStep + 1);
            }
        },

        prevStep: function() {
            this.showMessage('', '');
            if (this.currentStep > 0) {
                this.showStep(this.currentStep - 1);
            }
        },

        isValidEmail: function(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        },

        loadServices: function() {
            var self = this;
            var preselected = this.wrap.data('service-id');

            $.getJSON(nsol.ajaxUrl, {
                action: 'nsol_get_services',
                nonce: nsol.nonce
            }, function(resp) {
                var $grid = $('.nsol-service-grid');
                $grid.empty();

                if (resp.success && resp.data && resp.data.length) {
                    $.each(resp.data, function(i, s) {
                        var price = parseFloat(s.price) || 0;
                        var duration = parseInt(s.duration) || 0;
                        var $card = $('<div>')
                            .addClass('nsol-service-card')
                            .data('id', s.id)
                            .data('price', price);

                        var check = $('<span>').addClass('nsol-service-check');
                        var name = $('<div>').addClass('nsol-service-name').text(s.title);
                        var meta = $('<div>').addClass('nsol-service-meta');

                        if (duration > 0) {
                            meta.append('<span>' + duration + ' ' + nsol.i18n.minutes + '</span>');
                        }
                        if (price > 0) {
                            meta.append('<span>' + nsol.currency + price.toFixed(2) + '</span>');
                        }

                        $card.append(check, name, meta);
                        if (s.description) {
                            $card.append($('<div>').addClass('nsol-service-desc').text(s.description));
                        }
                        if (s.id === preselected) {
                            $card.addClass('selected');
                            self.selectedService = s.id;
                            self.servicePrice = price;
                            self.totalAmount = price;
                        }
                        $grid.append($card);
                    });

                    if (preselected) {
                        self.loadStaff();
                        self.loadLocations();
                    }
                } else {
                    $grid.html('<p class="nsol-error">' + (nsol.i18n.noServices || 'No services available.') + '</p>');
                }
            }).fail(function() {
                $('.nsol-service-grid').html('<p class="nsol-error">' + (nsol.i18n.loadingError || 'Error loading services.') + '</p>');
            });
        },

        loadStaff: function() {
            var self = this;
            $.getJSON(nsol.ajaxUrl, {
                action: 'nsol_get_staff',
                service_id: this.selectedService,
                nonce: nsol.nonce
            }, function(resp) {
                var $select = $('.nsol-staff-select');
                $select.find('option:not(:first)').remove();
                if (resp.success && resp.data && resp.data.length) {
                    $.each(resp.data, function(i, s) {
                        $select.append($('<option>').val(s.id).text(s.title));
                    });
                    if (resp.data.length === 1) {
                        self.selectedStaff = resp.data[0].id;
                        $select.val(self.selectedStaff);
                    }
                    $('.nsol-step-staff').show();
                } else {
                    self.selectedStaff = 0;
                    $('.nsol-step-staff').hide();
                }
            });
        },

        loadLocations: function() {
            var self = this;
            $.getJSON(nsol.ajaxUrl, {
                action: 'nsol_get_locations',
                nonce: nsol.nonce
            }, function(resp) {
                var $select = $('.nsol-location-select');
                $select.find('option:not(:first)').remove();
                if (resp.success && resp.data && resp.data.length) {
                    $.each(resp.data, function(i, l) {
                        $select.append($('<option>').val(l.id).text(l.title));
                    });
                    $('.nsol-step-location').show();
                } else {
                    self.selectedLocation = 0;
                    $('.nsol-step-location').hide();
                }
            });
        },

        loadSlots: function(date) {
            var self = this;
            this.selectedDate = date;
            this.selectedSlot = null;
            $('.nsol-time-slots').html('<p>' + (nsol.i18n.loading || 'Loading...') + '</p>');

            $.getJSON(nsol.ajaxUrl, {
                action: 'nsol_get_slots',
                service_id: this.selectedService,
                staff_id: this.selectedStaff || 0,
                date: date,
                location_id: this.selectedLocation || 0,
                nonce: nsol.nonce
            }, function(resp) {
                var $container = $('.nsol-time-slots');
                $container.empty();
                if (resp.success && resp.data && resp.data.length) {
                    $.each(resp.data, function(i, slot) {
                        var price = parseFloat(slot.price) || self.servicePrice;
                        var $slot = $('<div>')
                            .addClass('nsol-time-slot')
                            .data('start', slot.start)
                            .data('end', slot.end)
                            .data('staff', slot.staff_id)
                            .data('price', price)
                            .data('time', slot.time);
                        var html = '<span class="slot-time">' + slot.time + '</span>';
                        if (price > 0) {
                            html += '<span class="slot-price">' + nsol.currency + price.toFixed(2) + '</span>';
                        }
                        $slot.html(html);
                        if (parseInt(slot.available) < 1) {
                            $slot.addClass('unavailable');
                        }
                        $container.append($slot);
                    });
                } else {
                    $container.html('<div class="nsol-no-slots">' + (nsol.i18n.noSlots || 'No available times.') + '</div>');
                }
            });
        },

        applyCoupon: function() {
            var self = this;
            var code = $('.nsol-coupon-input').val().trim();
            if (!code) return;

            $.getJSON(nsol.ajaxUrl, {
                action: 'nsol_validate_coupon',
                code: code,
                service_id: this.selectedService,
                amount: this.totalAmount,
                nonce: nsol.nonce
            }, function(resp) {
                var $msg = $('.nsol-coupon-message');
                if (resp.success) {
                    self.discountAmount = parseFloat(resp.data.discount) || 0;
                    $msg.html(resp.data.message).removeClass('error').addClass('success');
                } else {
                    self.discountAmount = 0;
                    $msg.html(resp.data.message || 'Invalid coupon.').removeClass('success').addClass('error');
                }
            });
        },

        showSummary: function() {
            var self = this;
            var $summary = $('.nsol-booking-summary');

            var serviceName = $('.nsol-service-card.selected .nsol-service-name').text() || '--';
            var staffName = $('.nsol-staff-select option:selected').text() || 'Any';
            var locationName = $('.nsol-location-select option:selected').text() || '--';
            var finalAmount = Math.max(0, this.totalAmount - this.discountAmount);

            var rows = [
                { label: nsol.i18n.service || 'Service', value: serviceName },
                { label: nsol.i18n.staff || 'Staff', value: staffName },
                { label: nsol.i18n.location || 'Location', value: locationName },
                { label: nsol.i18n.date || 'Date', value: this.selectedDate || '--' },
                { label: nsol.i18n.time || 'Time', value: this.selectedSlot ? this.selectedSlot.time : '--' },
            ];

            if (this.totalAmount > 0) {
                rows.push({ label: nsol.i18n.amount || 'Amount', value: nsol.currency + this.totalAmount.toFixed(2) });
            }

            if (this.discountAmount > 0) {
                rows.push({ label: nsol.i18n.discount || 'Discount', value: '-' + nsol.currency + this.discountAmount.toFixed(2) });
            }

            var html = '<table>';
            $.each(rows, function(i, row) {
                html += '<tr><td>' + row.label + '</td><td>' + row.value + '</td></tr>';
            });
            if (this.totalAmount > 0) {
                html += '<tr class="nsol-summary-total"><td>' + (nsol.i18n.total || 'Total') + '</td><td>' + nsol.currency + finalAmount.toFixed(2) + '</td></tr>';
            }
            html += '</table>';

            $summary.html(html);
        },

        submitBooking: function() {
            var self = this;
            var data = {
                service_id: this.selectedService,
                staff_id: this.selectedStaff || 0,
                location_id: this.selectedLocation || 0,
                start_date: this.selectedSlot ? this.selectedSlot.start : '',
                customer_name: $('[name="nsol_customer_name"]').val().trim(),
                customer_email: $('[name="nsol_customer_email"]').val().trim(),
                customer_phone: $('[name="nsol_customer_phone"]').val().trim(),
                notes: $('[name="nsol_notes"]').val().trim(),
                coupon_code: $('.nsol-coupon-input').val().trim() || '',
                capacity: 1,
                booking_type: 'appointment'
            };

            $('.nsol-submit-btn').prop('disabled', true).text(nsol.i18n.loading || 'Processing...');
            $('.nsol-loading').show();

            $.post(nsol.ajaxUrl, {
                action: 'nsol_submit_booking',
                data: data,
                nonce: nsol.nonce
            }, function(resp) {
                $('.nsol-submit-btn').prop('disabled', false).text(nsol.i18n.confirmBooking || 'Confirm Booking');
                $('.nsol-loading').hide();

                if (resp.success) {
                    if (resp.data.requires_payment && resp.data.checkout_url) {
                        window.location.href = resp.data.checkout_url;
                    } else {
                        self.showMessage('success', resp.data.message || (nsol.i18n.bookingSuccess || 'Booking confirmed!'));
                        self.resetForm();
                    }
                } else {
                    self.showMessage('error', resp.data.message || (nsol.i18n.bookingError || 'Booking failed. Please try again.'));
                }
            }).fail(function() {
                $('.nsol-submit-btn').prop('disabled', false).text(nsol.i18n.confirmBooking || 'Confirm Booking');
                $('.nsol-loading').hide();
                self.showMessage('error', nsol.i18n.bookingError || 'Booking failed. Please try again.');
            });
        },

        cancelBooking: function(bookingId) {
            var self = this;
            $('.nsol-loading').show();
            $.post(nsol.ajaxUrl, {
                action: 'nsol_cancel_booking',
                booking_id: bookingId,
                nonce: nsol.nonce
            }, function(resp) {
                if (resp.success) {
                    location.reload();
                } else {
                    alert(resp.data.message || 'Failed to cancel booking.');
                }
            }).fail(function() {
                alert('Error cancelling booking.');
            }).always(function() {
                $('.nsol-loading').hide();
            });
        },

        resetForm: function() {
            this.selectedService = null;
            this.selectedStaff = null;
            this.selectedLocation = null;
            this.selectedSlot = null;
            this.totalAmount = 0;
            this.discountAmount = 0;
            this.servicePrice = 0;

            $('.nsol-select').val('');
            $('.nsol-input').val('');
            $('.nsol-coupon-input').val('');
            $('.nsol-coupon-message').empty().removeClass('success error');
            $('.nsol-time-slots').empty();
            $('.nsol-service-card').removeClass('selected');

            this.showStep(0);
        },

        showMessage: function(type, message) {
            var $msg = $('.nsol-message');
            if (type && message) {
                $msg.removeClass('success error').addClass(type).html(message).show();
            } else {
                $msg.removeClass('success error').hide();
            }
        }
    };

    $(document).ready(function() {
        app.init();

        if ($.fn.datepicker) {
            $('.nsol-datepicker').datepicker({
                dateFormat: 'yy-mm-dd',
                minDate: 0,
                maxDate: '+90d',
                firstDay: 1,
                onSelect: function(dateText) {
                    app.loadSlots(dateText);
                }
            });
        }
    });

})(jQuery);
