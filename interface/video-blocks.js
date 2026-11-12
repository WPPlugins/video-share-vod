/* Readable native editor source; no compiled application or external service. */
(function (wp) {
    'use strict';
    const h = wp.element.createElement, { __ } = wp.i18n;
    const { InspectorControls, useBlockProps } = wp.blockEditor;
    const { PanelBody, SelectControl, TextControl, RangeControl, ToggleControl, Spinner } = wp.components;
    const SSR = wp.serverSideRender.default || wp.serverSideRender;
    function preview(name, a, schema) { return h('div', { inert: '', className: 'vwvs-block-preview' }, h(SSR, { block: name, attributes: Object.fromEntries(Object.entries(a).filter(([k]) => Object.hasOwn(schema, k))), httpMethod: 'POST', LoadingResponsePlaceholder: () => h(Spinner), ErrorResponsePlaceholder: () => h('p', { role: 'status' }, __('Preview unavailable. Settings are retained; open the page to check the video.', 'video-share-vod')) })); }
    function Listing({ attributes: a, setAttributes }) {
        const change = (key, value) => setAttributes({ [key]: value });
        const text = (key, label, help) => h(TextControl, { label, help, value: a[key], onChange: v => change(key, v) });
        const toggle = (key, label) => h(ToggleControl, { label, checked: !!a[key], onChange: v => change(key, Number(v)) });
        return h('div', useBlockProps({ className: 'vwvs-block-editor' }),
            h(InspectorControls, null,
                h(PanelBody, { title: __('Video presentation', 'video-share-vod') },
                    h(SelectControl, { label: __('Layout', 'video-share-vod'), value: a.layout, options: [{ label: __('Site default', 'video-share-vod'), value: '' }, { label: __('Styled tiles', 'video-share-vod'), value: 'legacy' }, { label: __('Cards', 'video-share-vod'), value: 'grid' }, { label: __('List', 'video-share-vod'), value: 'list' }, { label: __('Creator feed', 'video-share-vod'), value: 'feed' }, { label: __('Justified', 'video-share-vod'), value: 'justified' }], onChange: v => change('layout', v) }),
                    h(RangeControl, { label: __('Videos per page', 'video-share-vod'), value: a.perpage, min: 1, max: 100, onChange: v => change('perpage', v) }),
                    h(RangeControl, { label: __('Columns (zero uses site default)', 'video-share-vod'), value: a.perrow, min: 0, max: 12, onChange: v => change('perrow', v) }), toggle('menu', __('Show filter menu', 'video-share-vod')), toggle('select_layout', __('Show layout selector', 'video-share-vod'))),
                h(PanelBody, { title: __('Video filters', 'video-share-vod'), initialOpen: false },
                    text('playlist', __('Playlist slug', 'video-share-vod')), text('user_id', __('Creator user ID', 'video-share-vod'), __('Leave empty to include all eligible creators.', 'video-share-vod')), text('category_id', __('Category ID', 'video-share-vod')), text('tags', __('Tag slugs', 'video-share-vod')), text('name', __('Title search', 'video-share-vod')),
                    h(SelectControl, { label: __('Order', 'video-share-vod'), value: a.order_by, options: [{ label: __('Site default', 'video-share-vod'), value: '' }, { label: __('Newest first', 'video-share-vod'), value: 'post_date' }, { label: __('Most viewed', 'video-share-vod'), value: 'video-views' }, { label: __('Highest rating', 'video-share-vod'), value: 'rateStarReview_rating' }], onChange: v => change('order_by', v) })),
                h(PanelBody, { title: __('Visitor controls', 'video-share-vod'), initialOpen: false }, toggle('select_category', __('Category filter', 'video-share-vod')), toggle('select_order', __('Order filter', 'video-share-vod')), toggle('select_name', __('Title search field', 'video-share-vod')), toggle('select_tags', __('Tags search field', 'video-share-vod')))),
            h('strong', null, __('Video sharing catalog', 'video-share-vod')), h('p', null, __('Published videos use the same native listing and access rules as shortcodes. Open the page to try filters, hover previews and viewer access.', 'video-share-vod')),
            preview('videowhisper/video-listing', a, window.vwvsVideoBlocks.listing));
    }
    function Player({ attributes: a, setAttributes }) {
        return h('div', useBlockProps({ className: 'vwvs-block-editor' }), h('strong', null, __('Video Share VOD player', 'video-share-vod')), h(TextControl, { label: __('Video post ID', 'video-share-vod'), help: __('Use the native Video post ID, not a Media Library attachment ID. Existing viewing, purchase and approval rules apply.', 'video-share-vod'), value: a.video, onChange: v => setAttributes({ video: v }) }), preview('videowhisper/video-player', a, window.vwvsVideoBlocks.player));
    }
    wp.blocks.registerBlockType('videowhisper/video-listing', { apiVersion: 3, title: __('Video sharing catalog', 'video-share-vod'), description: __('A video sharing catalog with native layouts, filters and access rules.', 'video-share-vod'), category: 'media', icon: 'playlist-video', attributes: window.vwvsVideoBlocks.listing, edit: Listing, save: () => null });
    wp.blocks.registerBlockType('videowhisper/video-player', { apiVersion: 3, title: __('Video Share VOD player', 'video-share-vod'), description: __('Play an existing video through its native access checks.', 'video-share-vod'), category: 'media', icon: 'video-alt3', attributes: window.vwvsVideoBlocks.player, edit: Player, save: () => null });
})(window.wp);
