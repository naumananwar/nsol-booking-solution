(function(blocks, element, components, editor, i18n) {
    var el = element.createElement;
    var __ = i18n.__;

    blocks.registerBlockType('nsol-booking/booking-form', {
        title: __('Booking Form', 'nsol-booking'),
        description: __('Display the NSOL booking form.', 'nsol-booking'),
        icon: 'calendar-alt',
        category: 'widgets',
        keywords: [__('booking', 'nsol-booking'), __('appointment', 'nsol-booking'), __('schedule', 'nsol-booking')],
        attributes: {
            service_id: { type: 'number', default: 0 },
            staff_id: { type: 'number', default: 0 },
            location_id: { type: 'number', default: 0 },
            mode: { type: 'string', default: 'wizard' },
            show_coupon: { type: 'string', default: 'yes' },
        },
        edit: function(props) {
            var attributes = props.attributes;
            var setAttributes = props.setAttributes;

            return el('div', { className: 'nsol-booking-block-placeholder' },
                el('h3', {}, __('NSOL Booking Form', 'nsol-booking')),
                el('p', {}, __('The booking form will display on the frontend.', 'nsol-booking')),
                el(components.SelectControl, {
                    label: __('Display Mode', 'nsol-booking'),
                    value: attributes.mode,
                    options: [
                        { label: __('Step-by-step Wizard', 'nsol-booking'), value: 'wizard' },
                        { label: __('Calendar View', 'nsol-booking'), value: 'calendar' },
                        { label: __('List View', 'nsol-booking'), value: 'list' },
                    ],
                    onChange: function(value) { setAttributes({ mode: value }); }
                }),
                el(components.ToggleControl, {
                    label: __('Show Coupon Field', 'nsol-booking'),
                    checked: attributes.show_coupon === 'yes',
                    onChange: function(value) { setAttributes({ show_coupon: value ? 'yes' : 'no' }); }
                })
            );
        },
        save: function() {
            return null;
        }
    });

})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.editor, window.wp.i18n);
