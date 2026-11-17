/* Native saved OTT presentation. Editor illustration contains no viewer or media data. */
(function (wp) {
    'use strict';
    if (!wp?.blocks || !wp.element || !wp.blockEditor) { return; }
    const h = wp.element.createElement, __ = wp.i18n.__;
    const {InspectorControls, useBlockProps} = wp.blockEditor;
    const {PanelBody, SelectControl, RangeControl, ToggleControl, Button} = wp.components;
    const layouts = [
        {value:'grid', label:__('Cards', 'video-share-vod')},
        {value:'justified', label:__('Justified', 'video-share-vod')},
        {value:'list', label:__('List', 'video-share-vod')},
        {value:'feed', label:__('Creator feed', 'video-share-vod')},
        {value:'legacy', label:__('Styled tiles', 'video-share-vod')}
    ];
    wp.blocks.registerBlockType('videowhisper/ott-catalog', {
        apiVersion:3,
        title:__('Streaming catalog', 'video-share-vod'),
        description:__('Browse movies, series, documentaries and concerts with saved listing controls.', 'video-share-vod'),
        icon:'video-alt3', category:'widgets', supports:{html:false,multiple:false},
        attributes:{layout:{type:'string',default:'grid'},perpage:{type:'number',default:24},select_layout:{type:'boolean',default:true}},
        edit({attributes, setAttributes}) {
            const label = layouts.find(x => x.value === attributes.layout)?.label || layouts[0].label;
            return h('div', useBlockProps(),
                h(InspectorControls, null, h(PanelBody, {title:__('Catalog presentation', 'video-share-vod')},
                    h(SelectControl, {label:__('Listing layout', 'video-share-vod'),value:attributes.layout,options:layouts,onChange:value=>setAttributes({layout:value})}),
                    h(RangeControl, {label:__('Available titles per page', 'video-share-vod'),value:attributes.perpage,min:1,max:48,onChange:value=>setAttributes({perpage:value || 24})}),
                    h(ToggleControl, {label:__('Let viewers choose a layout', 'video-share-vod'),checked:attributes.select_layout,onChange:value=>setAttributes({select_layout:value})})
                )),
                h('div', {style:{padding:'20px',border:'1px solid #a6b8b1',borderRadius:'10px'}},
                    h('strong', null, __('Streaming catalog', 'video-share-vod')),
                    h('p', null, __('Choose a starting presentation, then refine the controls in the sidebar.', 'video-share-vod')),
                    h('p', null, __('Use one Streaming catalog per page. Its filters and pagination apply to that catalog.', 'video-share-vod')),
                    h('div', {style:{display:'flex',flexWrap:'wrap',gap:'8px'}},
                        h(Button, {variant:'secondary',onClick:()=>setAttributes({layout:'justified',perpage:24,select_layout:true})}, __('OTT showcase', 'video-share-vod')),
                        h(Button, {variant:'secondary',onClick:()=>setAttributes({layout:'grid',perpage:24,select_layout:true})}, __('Video library', 'video-share-vod')),
                        h(Button, {variant:'secondary',onClick:()=>setAttributes({layout:'list',perpage:12,select_layout:true})}, __('Compact collection', 'video-share-vod'))
                    ),
                    h('p', null, label),
                    h('p', null, __('The published page includes search, type, genre and publisher-guidance filters with current viewer access checks.', 'video-share-vod')),
                    h('p', null, __('This preview does not load media, viewer history, watchlists or purchase data. Enable Catalog and discovery in the plugin settings, then test the page as a viewer.', 'video-share-vod'))
                )
            );
        },
        save() { return null; }
    });
})(window.wp);
