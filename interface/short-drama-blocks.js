/* Readable native editor source. Previews use document-authorized data and never load media. */
(function (wp) {
    'use strict';
    const h = wp.element.createElement, {useState, useEffect} = wp.element;
    const {__, _n, sprintf} = wp.i18n;
    const {useBlockProps, InspectorControls} = wp.blockEditor;
    const {PanelBody, SelectControl, TextControl, RangeControl, ToggleControl, ComboboxControl, Button, ButtonGroup, Spinner, Notice} = wp.components;
    const config = window.vwvsDramaBlocks;
    function useDocument() { return wp.data.useSelect(select => select('core/editor')?.getCurrentPostId() || 0, []); }
    function useRead(path, documentID) {
        const [state, setState] = useState({status: 'idle', data: null});
        useEffect(() => {
            let current = true; const controller = new AbortController();
            setState({status: documentID ? 'loading' : 'idle', data: null});
            if (!documentID) return () => { current = false; controller.abort(); };
            const timer = setTimeout(() => {
                wp.apiFetch({path, signal: controller.signal}).then(data => { if (current) setState({status: 'ready', data}); }).catch(error => { if (current && error.name !== 'AbortError') setState({status: 'error', data: null}); });
            }, 250);
            return () => { current = false; clearTimeout(timer); controller.abort(); };
        }, [path, documentID]);
        return state;
    }
    function status(state, documentID) {
        if (!documentID) return h('p', {role: 'status'}, __('Save this draft before loading Short Drama previews.', 'video-share-vod'));
        if (state.status === 'loading') return h(Spinner);
        if (state.status === 'error') return h(Notice, {status: 'warning', isDismissible: false}, __('Preview unavailable for this document or account. Block settings are retained. Reload or check the page with its native viewer permissions.', 'video-share-vod'));
        return null;
    }
    function count(item) {
        /* translators: %1$d: Number of episodes in a saved series. */
        return sprintf(_n('%1$d episode', '%1$d episodes', item.episode_count, 'video-share-vod'), item.episode_count);
    }
    function card(item) {
        return h('article', {className: 'vwvs-drama-preview-card', key: item.id}, h('strong', null, item.title), h('p', null, item.genres.join(' · ')), h('p', null, item.description), h('small', null, count(item)));
    }
    function Preview({kind, attributes, documentID}) {
        const values = {document: String(documentID), kind};
        Object.entries(attributes).forEach(([key, value]) => { if (Object.hasOwn(config[kind], key)) values[key] = typeof value === 'boolean' ? String(Number(value)) : String(value); });
        const state = useRead('/videowhisper-vod/v1/editor-drama-preview?' + new URLSearchParams(values), documentID);
        const items = Array.isArray(state.data?.items) ? state.data.items : [];
        let body = null;
        if (state.status === 'ready' && !items.length) body = h('p', null, kind === 'series' ? __('Choose an available series. Administrators can organize and review series in Video Share VOD > Short Drama.', 'video-share-vod') : __('No public series match these discovery settings.', 'video-share-vod'));
        if (state.status === 'ready' && kind === 'discovery' && items.length) body = h('div', {className: 'vwvs-drama-preview-catalog'}, items.map(card));
        if (state.status === 'ready' && kind === 'series' && items[0]) {
            const item = items[0];
            const groups = (item.groups || []).map((group, index) => h('section', {key: index},
                h('h4', null, group.title), h('ul', null, group.episodes.map((episode, position) => h('li', {key: position}, episode.label, ' · ', episode.title || __('Access required or unavailable', 'video-share-vod'))))));
            const stage = h('div', {className: 'vwvs-drama-preview-player'}, h('span', {className: 'dashicons dashicons-format-video', 'aria-hidden': true}), h('p', null, __('Playback is disabled in this editor preview.', 'video-share-vod')));
            body = h('div', {className: 'vwvs-drama-preview-series'}, card(item),
                !item.public && h(Notice, {status: 'info', isDismissible: false}, __('This series is unlisted. Its public viewer remains unavailable until an administrator reviews and enables series visibility.', 'video-share-vod')),
                h('div', {className: 'vwvs-drama-preview-columns'}, stage, h('div', null, groups)),
                item.episode_count > 20 && h('p', null, __('The editor preview shows up to 20 episode labels. Open the series editor to review the full order.', 'video-share-vod')));
        }
        return h('section', {className: 'vwvs-drama-block-preview', 'aria-label': __('Short Drama editor preview', 'video-share-vod')}, status(state, documentID), body,
            h('p', {className: 'vwvs-drama-preview-note'}, __('Read-only preview. No media, views, ratings, purchases or watch progress are changed. Open the page as a separate viewer to test access and playback.', 'video-share-vod')));
    }
    function Series({attributes: a, setAttributes}) {
        const documentID = useDocument(); const [search, setSearch] = useState(''), [page, setPage] = useState(1), [previewOpen, setPreviewOpen] = useState(true);
        const state = useRead('/videowhisper-vod/v1/editor-drama-series?' + new URLSearchParams({document: String(documentID), search, page: String(page), selected: /^[1-9][0-9]{0,9}$/.test(a.series) ? a.series : '0'}), documentID);
        const items = Array.isArray(state.data?.items) ? state.data.items : [], selected = state.data?.selected;
        const options = items.map(item => ({value: String(item.id), label: item.title}));
        if (selected && !options.some(item => item.value === String(selected.id))) options.push({value: String(selected.id), label: selected.title});
        return h('div', useBlockProps({className: 'vwvs-drama-block-editor'}), h('h3', null, __('Short Drama series', 'video-share-vod')),
            h(ComboboxControl, {label: __('Find a Short Drama series', 'video-share-vod'), value: a.series || '', options, onFilterValueChange: value => {setSearch(String(value).slice(0, 100)); setPage(1);}, onChange: value => {if (value === null) setAttributes({series: ''}); else if (options.some(item => item.value === value)) setAttributes({series: value});}}),
            status(state, documentID), state.status === 'ready' && a.series && !selected && h('p', {role: 'status'}, __('Saved series ID retained. It is unavailable to this editor account or no longer configured as a series.', 'video-share-vod')),
            h(ButtonGroup, null, page > 1 && h(Button, {variant: 'secondary', disabled: state.status === 'loading', onClick: () => setPage(p => p - 1)}, __('Previous series', 'video-share-vod')), state.data?.has_more && h(Button, {variant: 'secondary', disabled: state.status === 'loading', onClick: () => setPage(p => p + 1)}, __('More series', 'video-share-vod'))),
            selected?.edit_url && h('p', null, h(Button, {variant: 'link', href: selected.edit_url, target: '_blank', rel: 'noopener noreferrer'}, __('Review series order, seasons and prices', 'video-share-vod'))),
            h('details', null, h('summary', null, __('Use an existing series ID', 'video-share-vod')), h(TextControl, {label: __('Series playlist ID', 'video-share-vod'), value: a.series, onChange: value => setAttributes({series: value})})),
            h(ToggleControl, {label: __('Show editor preview', 'video-share-vod'), checked: previewOpen, onChange: setPreviewOpen}), previewOpen && h(Preview, {kind: 'series', attributes: a, documentID}));
    }
    function Discovery({attributes: a, setAttributes}) {
        const documentID = useDocument();
        const options = [{label: __('All genres', 'video-share-vod'), value: ''}, ...Object.entries(config.genres).map(([value, label]) => ({value, label}))];
        const controls = h(PanelBody, {title: __('Discovery settings', 'video-share-vod')},
            h(SelectControl, {label: __('Genre', 'video-share-vod'), value: a.genre, options, onChange: genre => setAttributes({genre})}),
            h(TextControl, {label: __('Initial series search', 'video-share-vod'), value: a.search, maxLength: 100, onChange: search => setAttributes({search})}),
            h(RangeControl, {label: __('Series per page', 'video-share-vod'), value: a.perPage, min: 1, max: 20, onChange: perPage => setAttributes({perPage})}),
            h(ToggleControl, {label: __('Show visitor search and genre filters', 'video-share-vod'), checked: a.showFilters, onChange: showFilters => setAttributes({showFilters})}));
        return h('div', useBlockProps({className: 'vwvs-drama-block-editor'}), h('h3', null, __('Short Drama discovery', 'video-share-vod')), h(InspectorControls, null, controls),
            h('p', null, __('Viewers can open a public series from this catalog. Its native episode access and optional watch progress remain authoritative.', 'video-share-vod')),
            h(Preview, {kind: 'discovery', attributes: a, documentID}));
    }
    wp.blocks.registerBlockType('videowhisper/short-drama-series', {apiVersion: 3, title: __('Short Drama series', 'video-share-vod'), description: __('Present a saved series with seasons and native episode access.', 'video-share-vod'), category: 'media', icon: 'video-alt3', attributes: config.series, edit: Series, save: () => null});
    wp.blocks.registerBlockType('videowhisper/short-drama-discovery', {apiVersion: 3, title: __('Short Drama discovery', 'video-share-vod'), description: __('Help viewers find public series by title and genre.', 'video-share-vod'), category: 'media', icon: 'playlist-video', attributes: config.discovery, edit: Discovery, save: () => null});
})(window.wp);
