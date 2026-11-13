/* Public category names only. Native controls remain the no-JavaScript fallback. */
(function () {
    'use strict';
    const seen=new WeakSet();
    function mount(root) {
        if(!window.jQuery?.fn.dropdown)return;
        root.querySelectorAll('select[data-vwvs-category-search]').forEach(select=>{
            if(seen.has(select))return;seen.add(select);
            const settings={preserveHTML:false,forceSelection:false,saveRemoteData:false,fullTextSearch:true};
            const raw=select.dataset.vwvsEndpoint;
            if(raw&&window.jQuery.fn.api){
                let endpoint;
                try{endpoint=new URL(raw,location.href);if(endpoint.origin!==location.origin||endpoint.username||endpoint.password||(!endpoint.pathname.endsWith('/wp/v2/categories')&&endpoint.searchParams.get('rest_route')!=='/wp/v2/categories'))return;const route=endpoint.searchParams.get('rest_route');endpoint.search='';if(route)endpoint.searchParams.set('rest_route',route);endpoint.hash='';}catch{return;}
                endpoint.searchParams.set('per_page','20');endpoint.searchParams.set('hide_empty','true');endpoint.searchParams.set('_fields','id,name');endpoint.searchParams.set('orderby','name');endpoint.searchParams.set('order','asc');
                settings.apiSettings={url:endpoint.href+'&search={query}',cache:false,throttle:250,onFailure:()=>{
                    const holder=select.parentElement;
                    if(holder.classList.contains('dropdown')){window.jQuery(holder).dropdown('destroy');select.className='ui compact';select.setAttribute('aria-label',select.dataset.vwvsLabel||'Category');holder.replaceWith(select);const note=document.createElement('small');note.setAttribute('role','status');note.textContent=select.dataset.vwvsError||'Category search is unavailable. Choose a loaded category or reload to try again.';select.after(note);}
                },
                    onResponse:response=>{
                        // Older Fomantic API cloning turns a top-level REST array into numeric object keys.
                        const rows=Array.isArray(response)?response:response&&typeof response==='object'&&Object.keys(response).every(key=>/^(0|[1-9][0-9]*)$/.test(key))?Object.values(response):[];
                        return {success:true,results:[{name:select.dataset.vwvsAll||'All categories',value:'0'},...rows.slice(0,20).filter(item=>item&&Number.isSafeInteger(item.id)&&item.id>0&&typeof item.name==='string').map(item=>({name:item.name.slice(0,250),value:String(item.id)}))]};
                    }};
                settings.filterRemoteData=false;settings.minCharacters=2;
            }
            window.jQuery(select).dropdown(settings);
            const search=select.parentElement.querySelector('input.search');
            if(search){search.setAttribute('aria-label',select.dataset.vwvsLabel||'Category');search.setAttribute('role','combobox');search.setAttribute('aria-autocomplete','list');}
        });
    }
    window.vwvsCategorySearchV1={mount};
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>mount(document));else mount(document);
    document.addEventListener('vwvs:listings',()=>mount(document));
})();
