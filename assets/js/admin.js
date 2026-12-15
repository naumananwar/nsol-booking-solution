(function($) {
    'use strict';

    var nsolAdmin = {
        init: function() {
            this.initCalendar();
            this.initAvailability();
            this.initBreaks();
            this.initDaysOff();
            this.initCustomFields();
            this.initStatusChange();
        },

        initCalendar: function() {
            var $calendar = $('#nsol-calendar');
            if (!$calendar.length) return;
            this.calendarDate = new Date();
            this.calendarEvents = [];
            this.renderCalendar();
            this.loadCalendarEvents();
        },

        renderCalendar: function() {
            var $calendar = $('#nsol-calendar');
            var self = this;
            var year = this.calendarDate.getFullYear();
            var month = this.calendarDate.getMonth();
            var today = new Date();
            today.setHours(0,0,0,0);

            var firstDay = new Date(year, month, 1);
            var lastDay = new Date(year, month + 1, 0);
            var startDow = firstDay.getDay();
            var daysInMonth = lastDay.getDate();
            var monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            var dayNames = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];

            var html = '<div class="nsol-cal-header">';
            html += '<button class="button nsol-cal-prev">&larr;</button>';
            html += '<h2>' + monthNames[month] + ' ' + year + '</h2>';
            html += '<button class="button nsol-cal-next">&rarr;</button>';
            html += '</div>';

            html += '<table class="nsol-cal-table"><thead><tr>';
            for (var d = 0; d < 7; d++) {
                html += '<th>' + dayNames[d] + '</th>';
            }
            html += '</tr></thead><tbody><tr>';

            for (var i = 0; i < startDow; i++) {
                html += '<td class="nsol-cal-empty"></td>';
            }

            for (var day = 1; day <= daysInMonth; day++) {
                var dateStr = year + '-' + String(month+1).padStart(2,'0') + '-' + String(day).padStart(2,'0');
                var cellDate = new Date(year, month, day);
                var hasEvents = this.calendarEvents.some(function(e) {
                    return e.start && e.start.indexOf(dateStr) === 0;
                });
                var isToday = cellDate.getTime() === today.getTime();
                var cls = 'nsol-cal-day';
                if (hasEvents) cls += ' has-events';
                if (isToday) cls += ' is-today';
                html += '<td class="' + cls + '" data-date="' + dateStr + '">' + day + '</td>';
                if ((startDow + day) % 7 === 0) {
                    html += '</tr><tr>';
                }
            }

            var remaining = (7 - ((startDow + daysInMonth) % 7)) % 7;
            for (var e = 0; e < remaining; e++) {
                html += '<td class="nsol-cal-empty"></td>';
            }

            html += '</tr></tbody></table>';
            html += '<div class="nsol-cal-events"></div>';

            $calendar.html(html);

            $calendar.find('.nsol-cal-prev').on('click', function() {
                self.calendarDate.setMonth(self.calendarDate.getMonth() - 1);
                self.renderCalendar();
                self.loadCalendarEvents();
            });
            $calendar.find('.nsol-cal-next').on('click', function() {
                self.calendarDate.setMonth(self.calendarDate.getMonth() + 1);
                self.renderCalendar();
                self.loadCalendarEvents();
            });
            $calendar.find('.nsol-cal-day').on('click', function() {
                $calendar.find('.nsol-cal-day.selected').removeClass('selected');
                $(this).addClass('selected');
                self.showDayEvents($(this).data('date'));
            });
        },

        loadCalendarEvents: function() {
            var self = this;
            var year = this.calendarDate.getFullYear();
            var month = String(this.calendarDate.getMonth() + 1).padStart(2, '0');
            var start = year + '-' + month + '-01';
            var end = year + '-' + month + '-31';

            $.getJSON(nsolBookingAdmin.ajaxUrl, {
                action: 'nsol_get_calendar_events',
                start: start,
                end: end,
                nonce: nsolBookingAdmin.nonce
            }, function(response) {
                self.calendarEvents = Array.isArray(response) ? response : (response.data || []);
                self.renderCalendar();
            });
        },

        showDayEvents: function(dateStr) {
            var $container = $('#nsol-calendar .nsol-cal-events');
            var dayEvents = this.calendarEvents.filter(function(e) {
                return e.start && e.start.indexOf(dateStr) === 0;
            });

            if (!dayEvents.length) {
                $container.html('<p>No bookings on ' + dateStr + '</p>');
                return;
            }

            var html = '<h3>Bookings on ' + dateStr + '</h3><ul class="nsol-cal-events-list">';
            $.each(dayEvents, function(i, e) {
                var time = e.start ? e.start.substr(11, 5) : '';
                html += '<li><a href="' + e.url + '">' + time + ' - ' + e.title + '</a></li>';
            });
            html += '</ul>';
            $container.html(html);
        },

        initAvailability: function() {
            var $table = $('#nsol-availability-table');
            if (!$table.length) return;

            var self = this;
            $('#nsol-av-staff-filter').on('change', function() {
                self.loadAvailability($(this).val());
            });
            this.loadAvailability($('#nsol-av-staff-filter').val());

            $('#nsol-add-availability').on('click', function() {
                var row = $('<tr>');
                row.html([
                    '<td><select class="nsol-av-day">',
                    '<option value="0">Sun</option>',
                    '<option value="1">Mon</option>',
                    '<option value="2">Tue</option>',
                    '<option value="3">Wed</option>',
                    '<option value="4">Thu</option>',
                    '<option value="5">Fri</option>',
                    '<option value="6">Sat</option>',
                    '</select></td>',
                    '<td><input type="time" class="nsol-av-start" value="09:00"></td>',
                    '<td><input type="time" class="nsol-av-end" value="17:00"></td>',
                    '<td><input type="number" class="nsol-av-duration" value="30" min="1" style="width:70px"></td>',
                    '<td><input type="number" class="nsol-av-max" value="1" min="1" style="width:70px"></td>',
                    '<td><button class="button nsol-save-av">Save</button> <button class="button nsol-del-av">X</button></td>'
                ].join(''));
                $table.find('tbody').append(row);
            });

            $table.on('click', '.nsol-save-av', function() {
                var $row = $(this).closest('tr');
                var data = {
                    staff_id: parseInt($('#nsol-av-staff-filter').val()) || 0,
                    day_of_week: parseInt($row.find('.nsol-av-day').val()),
                    start_time: $row.find('.nsol-av-start').val(),
                    end_time: $row.find('.nsol-av-end').val(),
                    slot_duration: parseInt($row.find('.nsol-av-duration').val()) || 30,
                    max_bookings: parseInt($row.find('.nsol-av-max').val()) || 1
                };
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_save_availability',
                    data: data,
                    nonce: nsolBookingAdmin.nonce
                }, function(resp) {
                    if (resp.success) {
                        self.loadAvailability($('#nsol-av-staff-filter').val());
                    }
                });
            });

            $table.on('click', '.nsol-del-av', function() {
                if (!confirm(nsolBookingAdmin.i18n.confirmDelete)) return;
                var id = $(this).data('id');
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_delete_availability',
                    id: id,
                    nonce: nsolBookingAdmin.nonce
                }, function(resp) {
                    if (resp.success) {
                        self.loadAvailability($('#nsol-av-staff-filter').val());
                    }
                });
            });
        },

        loadAvailability: function(staffId) {
            var $table = $('#nsol-availability-table tbody');
            $.getJSON(nsolBookingAdmin.ajaxUrl, {
                action: 'nsol_get_availability',
                staff_id: staffId || 0,
                nonce: nsolBookingAdmin.nonce
            }, function(resp) {
                if (resp.success) {
                    $table.empty();
                    $.each(resp.data, function(i, item) {
                        var days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                        $table.append([
                            '<tr>',
                            '<td>' + days[item.day_of_week] + '</td>',
                            '<td>' + (item.staff_name || 'All') + '</td>',
                            '<td>' + item.start_time + '</td>',
                            '<td>' + item.end_time + '</td>',
                            '<td>' + item.slot_duration + ' min</td>',
                            '<td>' + item.max_bookings + '</td>',
                            '<td><button class="button nsol-del-av" data-id="' + item.id + '">X</button></td>',
                            '</tr>'
                        ].join(''));
                    });
                }
            });
        },

        initBreaks: function() {
            var $table = $('#nsol-breaks-table');
            if (!$table.length) return;
            var self = this;

            $('#nsol-breaks-staff-filter').on('change', function() {
                self.loadBreaks($(this).val());
            });
            this.loadBreaks($('#nsol-breaks-staff-filter').val());

            $('#nsol-add-break').on('click', function() {
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_save_break',
                    data: { staff_id: parseInt($('#nsol-breaks-staff-filter').val()) || 0, day_of_week: 0, start_time: '12:00', end_time: '13:00' },
                    nonce: nsolBookingAdmin.nonce
                }, function() {
                    self.loadBreaks($('#nsol-breaks-staff-filter').val());
                });
            });

            $table.on('click', '.nsol-del-break', function() {
                if (!confirm(nsolBookingAdmin.i18n.confirmDelete)) return;
                var id = $(this).data('id');
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_delete_break',
                    id: id,
                    nonce: nsolBookingAdmin.nonce
                }, function() {
                    self.loadBreaks($('#nsol-breaks-staff-filter').val());
                });
            });
        },

        loadBreaks: function(staffId) {
            var $table = $('#nsol-breaks-table tbody');
            $.getJSON(nsolBookingAdmin.ajaxUrl, {
                action: 'nsol_get_breaks',
                staff_id: staffId || 0,
                nonce: nsolBookingAdmin.nonce
            }, function(resp) {
                if (resp.success) {
                    $table.empty();
                    $.each(resp.data, function(i, item) {
                        var days = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                        $table.append([
                            '<tr>',
                            '<td>' + (item.staff_name || 'All') + '</td>',
                            '<td>' + (item.specific_date || days[item.day_of_week]) + '</td>',
                            '<td>' + item.start_time + '</td>',
                            '<td>' + item.end_time + '</td>',
                            '<td><button class="button nsol-del-break" data-id="' + item.id + '">X</button></td>',
                            '</tr>'
                        ].join(''));
                    });
                }
            });
        },

        initDaysOff: function() {
            var $table = $('#nsol-days-off-table');
            if (!$table.length) return;
            var self = this;

            $('#nsol-days-off-staff-filter').on('change', function() {
                self.loadDaysOff($(this).val());
            });
            this.loadDaysOff();

            $('#nsol-add-day-off').on('click', function() {
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_save_day_off',
                    data: { staff_id: parseInt($('#nsol-days-off-staff-filter').val()) || 0, title: 'Holiday', date_from: '2025-01-01', date_to: '2025-01-01' },
                    nonce: nsolBookingAdmin.nonce
                }, function() {
                    self.loadDaysOff($('#nsol-days-off-staff-filter').val());
                });
            });

            $table.on('click', '.nsol-del-day-off', function() {
                if (!confirm(nsolBookingAdmin.i18n.confirmDelete)) return;
                var id = $(this).data('id');
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_delete_day_off',
                    id: id,
                    nonce: nsolBookingAdmin.nonce
                }, function() {
                    self.loadDaysOff($('#nsol-days-off-staff-filter').val());
                });
            });
        },

        loadDaysOff: function(staffId) {
            var $table = $('#nsol-days-off-table tbody');
            $.getJSON(nsolBookingAdmin.ajaxUrl, {
                action: 'nsol_get_days_off',
                staff_id: staffId || 0,
                nonce: nsolBookingAdmin.nonce
            }, function(resp) {
                if (resp.success) {
                    $table.empty();
                    $.each(resp.data, function(i, item) {
                        $table.append([
                            '<tr>',
                            '<td>' + (item.staff_name || 'All') + '</td>',
                            '<td>' + item.title + '</td>',
                            '<td>' + item.date_from + '</td>',
                            '<td>' + item.date_to + '</td>',
                            '<td>' + (item.is_recurring_yearly ? 'Yes' : 'No') + '</td>',
                            '<td><button class="button nsol-del-day-off" data-id="' + item.id + '">X</button></td>',
                            '</tr>'
                        ].join(''));
                    });
                }
            });
        },

        initCustomFields: function() {
            var $table = $('#nsol-custom-fields-table');
            if (!$table.length) return;
            var self = this;

            this.loadCustomFields();

            $('#nsol-add-custom-field').on('click', function() {
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_save_custom_field',
                    data: { label: 'New Field', type: 'text', is_required: 0 },
                    nonce: nsolBookingAdmin.nonce
                }, function() {
                    self.loadCustomFields();
                });
            });

            $table.on('click', '.nsol-del-cf', function() {
                if (!confirm(nsolBookingAdmin.i18n.confirmDelete)) return;
                var id = $(this).data('id');
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_delete_custom_field',
                    id: id,
                    nonce: nsolBookingAdmin.nonce
                }, function() {
                    self.loadCustomFields();
                });
            });
        },

        loadCustomFields: function() {
            var $table = $('#nsol-custom-fields-table tbody');
            $.getJSON(nsolBookingAdmin.ajaxUrl, {
                action: 'nsol_get_custom_fields',
                nonce: nsolBookingAdmin.nonce
            }, function(resp) {
                if (resp.success) {
                    $table.empty();
                    $.each(resp.data, function(i, item) {
                        $table.append([
                            '<tr>',
                            '<td>' + item.label + '</td>',
                            '<td>' + item.type + '</td>',
                            '<td>' + (item.is_required ? 'Yes' : 'No') + '</td>',
                            '<td>' + item.position + '</td>',
                            '<td><button class="button nsol-del-cf" data-id="' + item.id + '">X</button></td>',
                            '</tr>'
                        ].join(''));
                    });
                }
            });
        },

        initStatusChange: function() {
            $('.nsol-status-select').on('change', function() {
                var bookingId = $(this).data('id');
                var status = $(this).val();
                $.post(nsolBookingAdmin.ajaxUrl, {
                    action: 'nsol_update_booking_status',
                    booking_id: bookingId,
                    status: status,
                    nonce: nsolBookingAdmin.nonce
                }, function(resp) {
                    if (resp.success) {
                        location.reload();
                    }
                });
            });
        }
    };

    $(document).ready(function() {
        nsolAdmin.init();
    });

})(jQuery);
