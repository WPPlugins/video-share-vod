/* Readable native editor source; no compiled application or external service. */
(function (wp) {
    'use strict';
    const h = wp.element.createElement, { __ } = wp.i18n;
    const icon=name=>h('i',{className:name+' icon','aria-hidden':true});
    const { InspectorControls, useBlockProps } = wp.blockEditor;
    const { PanelBody, SelectControl, TextControl, RangeControl, ToggleControl, Spinner } = wp.components;
    const SSR = wp.serverSideRender.default || wp.serverSideRender;
    function preview(name, a, schema) { return h('div', { inert: '', className: 'vwvs-block-preview' }, h(SSR, { block: name, attributes: Object.fromEntries(Object.entries(a).filter(([k]) => Object.hasOwn(schema, k))), httpMethod: 'POST', LoadingResponsePlaceholder: () => h(Spinner), ErrorResponsePlaceholder: () => h('p', { role: 'status' }, __('Preview unavailable. Settings are retained; open the page to check the video.', 'video-share-vod')) })); }
    function Listing({ attributes: a, setAttributes }) {
        const change = (key, value) => setAttributes({ [key]: value });
        const text = (key, label, help) => h(TextControl, { label, help, value: a[key], onChange: v => change(key, v) });
        const toggle = (key, label) => h(ToggleControl, { label, checked: !!a[key], onChange: v => change(key, Number(v)) });
        return h('div', useBlockProps({ className: 'vwvs-block-editor' }),
            h(wp.components.ButtonGroup, {className:'vwvs-editor-presets','aria-label':__('Video page presets','video-share-vod')},
                h(wp.components.Button,{variant:'secondary',icon:icon('th'),onClick:()=>setAttributes({layout:'grid',perpage:6,perrow:3,menu:0,select_layout:1})},__('Video library','video-share-vod')),
                h(wp.components.Button,{variant:'secondary',icon:icon('users'),onClick:()=>setAttributes({layout:'feed',perpage:6,perrow:1,menu:0,select_layout:0})},__('Creator feed','video-share-vod')),
                h(wp.components.Button,{variant:'secondary',icon:icon('th large'),onClick:()=>setAttributes({layout:'legacy',perpage:12,perrow:4,menu:0,select_layout:1})},__('Compact library','video-share-vod'))),
            h(InspectorControls, null,
                h(PanelBody, { title: __('Video presentation', 'video-share-vod') },
                    h(SelectControl, { label: __('Layout', 'video-share-vod'), value: a.layout, options: [{ label: __('Site default', 'video-share-vod'), value: '' }, { label: __('Styled tiles', 'video-share-vod'), value: 'legacy' }, { label: __('Cards', 'video-share-vod'), value: 'grid' }, { label: __('List', 'video-share-vod'), value: 'list' }, { label: __('Creator feed', 'video-share-vod'), value: 'feed' }, { label: __('Justified', 'video-share-vod'), value: 'justified' }], onChange: v => change('layout', v) }),
                    h(RangeControl, { label: __('Videos per page', 'video-share-vod'), value: a.perpage, min: 1, max: 100, onChange: v => change('perpage', v) }),
                    h(RangeControl, { label: __('Columns (zero uses site default)', 'video-share-vod'), value: a.perrow, min: 0, max: 12, onChange: v => change('perrow', v) }), toggle('menu', __('Show filter menu', 'video-share-vod')), toggle('select_layout', __('Show layout selector', 'video-share-vod'))),
                h(PanelBody, { title: __('Video filters', 'video-share-vod'), initialOpen: false },
                    text('playlist', __('Playlist slug', 'video-share-vod')), text('user_id', __('Creator user ID', 'video-share-vod'), __('Leave empty to include all eligible creators.', 'video-share-vod')), h(window.vwvsEditorSearchV1.Category,{value:a.category_id,onChange:v=>change('category_id',v)}), text('tags', __('Tag slugs', 'video-share-vod')), text('name', __('Title search', 'video-share-vod')),
                    h(SelectControl, { label: __('Order', 'video-share-vod'), value: a.order_by, options: [{ label: __('Site default', 'video-share-vod'), value: '' }, { label: __('Newest first', 'video-share-vod'), value: 'post_date' }, { label: __('Most viewed', 'video-share-vod'), value: 'video-views' }, { label: __('Highest rating', 'video-share-vod'), value: 'rateStarReview_rating' }], onChange: v => change('order_by', v) })),
                h(PanelBody, { title: __('Visitor controls', 'video-share-vod'), initialOpen: false }, toggle('select_category', __('Category filter', 'video-share-vod')), toggle('select_order', __('Order filter', 'video-share-vod')), toggle('select_name', __('Title search field', 'video-share-vod')), toggle('select_tags', __('Tags search field', 'video-share-vod')))),
            h('strong', null, __('Video sharing catalog', 'video-share-vod')), h('p', null, __('Published videos use the same native listing and access rules as shortcodes. Open the page to try filters, hover previews and viewer access.', 'video-share-vod')),
            h('details',null,h('summary',null,__('About these page presets', 'video-share-vod')),h('p',null,__('Presets change presentation and control visibility. Creator, category and access selections are retained; check the page as a separate fan before publishing.', 'video-share-vod'))),
            preview('videowhisper/video-listing', a, window.vwvsVideoBlocks.listing));
    }
    function Player({attributes:a,setAttributes}) {
        const {useEffect,useState}=wp.element;
        const documentID=wp.data.useSelect(select=>select('core/editor')?.getCurrentPostId()||0,[]);
        const [query,setQuery]=useState(''),[page,setPage]=useState(1),[result,setResult]=useState(null),[state,setState]=useState('idle'),[previewOpen,setPreviewOpen]=useState(false);
        useEffect(()=>{
            if(!documentID)return;
            let current=true;const controller=new AbortController();
            const timer=setTimeout(()=>{
                setState('loading');
                const path='/videowhisper-vod/v1/editor-videos?'+new URLSearchParams({document:String(documentID),search:query,page:String(page),selected:/^[1-9][0-9]{0,9}$/.test(a.video)?a.video:'0'});
                wp.apiFetch({path,signal:controller.signal}).then(data=>{if(current){setResult(data);setState('ready');}}).catch(error=>{if(current&&error.name!=='AbortError'){setResult(null);setState('error');}});
            },250);
            return()=>{current=false;clearTimeout(timer);controller.abort();};
        },[documentID,query,page,a.video]);
        const items=Array.isArray(result?.items)?result.items:[], selected=result?.selected;
        const options=items.map(item=>({value:String(item.id),label:item.title}));
        if(selected&&!options.some(x=>x.value===String(selected.id)))options.push({value:String(selected.id),label:selected.title});
        return h('div',useBlockProps({className:'vwvs-block-editor'}),
            h('h3',null,icon('video'),__('1. Choose your video','video-share-vod')),
            h(wp.components.ComboboxControl,{label:__('Find a video you can edit','video-share-vod'),value:a.video||'',options,onFilterValueChange:v=>{setQuery(String(v).slice(0,100));setPage(1);},onChange:v=>{if(v===null)setAttributes({video:''});else if(options.some(x=>x.value===v))setAttributes({video:v});},help:__('Search by title, then select a native video. Uploading, approval and viewer access stay in their normal workflows.','video-share-vod')}),
            h('div',{role:'status'},state==='loading'?__('Searching videos…','video-share-vod'):state==='error'?__('Video search is unavailable for this document or account. The saved ID is retained.','video-share-vod'):!documentID?__('Save this draft before searching your videos.','video-share-vod'):state==='ready'&&a.video&&!selected?__('Saved video ID retained. It is outside your editable selection; use the page preview to check its native viewing rules.','video-share-vod'):state==='ready'&&!items.length?__('No editable videos match this search. Try another title or use the native video editor first.','video-share-vod'):''),
            h(wp.components.ButtonGroup,null,page>1&&h(wp.components.Button,{variant:'secondary',disabled:state==='loading',onClick:()=>setPage(p=>p-1)},__('Previous videos','video-share-vod')),result?.has_more&&h(wp.components.Button,{variant:'secondary',disabled:state==='loading',onClick:()=>setPage(p=>p+1)},__('More videos','video-share-vod'))),
            selected&&h('div',{className:'vwvs-picker-selection'},selected.poster&&h('img',{src:selected.poster,alt:'',width:120,height:68}),h('strong',null,selected.title),h('span',null,selected.status_label||__('Video','video-share-vod')),h(wp.components.Button,{variant:'link',href:selected.edit_url,target:'_blank',rel:'noopener noreferrer',icon:icon('edit')},__('Review video in its editor','video-share-vod'))),
            h('details',null,h('summary',null,__('Use an existing video ID','video-share-vod')),h(TextControl,{label:__('Video post ID','video-share-vod'),help:__('Existing IDs remain supported. Use the native Video post ID, not a Media Library attachment ID.','video-share-vod'),value:a.video,onChange:v=>setAttributes({video:v})})),
            h('details',{onToggle:event=>setPreviewOpen(event.currentTarget.open)},h('summary',{className:'vwvs-preview-step'},icon('eye'),__('2. Check presentation and viewer access','video-share-vod')),previewOpen?preview('videowhisper/video-player',a,window.vwvsVideoBlocks.player):null,h('p',null,__('This preview is read-only. Open the page as a separate fan to test actual playback and access.','video-share-vod'))),
            h('details',null,h('summary',null,__('What this preview checks','video-share-vod')),h('p',null,__('The editor shows approved public artwork or a placeholder. Open the page as a separate fan to test playback, purchases and access. Selecting a video does not publish or approve it.','video-share-vod'))));
    }
    wp.blocks.registerBlockType('videowhisper/video-listing', { apiVersion: 3, title: __('Video sharing catalog', 'video-share-vod'), description: __('A video sharing catalog with native layouts, filters and access rules.', 'video-share-vod'), category: 'media', icon: 'playlist-video', attributes: window.vwvsVideoBlocks.listing, edit: Listing, save: () => null });
    wp.blocks.registerBlockType('videowhisper/video-player', { apiVersion: 3, title: __('Video Share VOD player', 'video-share-vod'), description: __('Play an existing video through its native access checks.', 'video-share-vod'), category: 'media', icon: 'video-alt3', attributes: window.vwvsVideoBlocks.player, edit: Player, save: () => null });
})(window.wp);
