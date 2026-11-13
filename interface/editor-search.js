/* Native, read-only category selection. Failed lookups never clear a saved ID. */
(function (wp) {
    'use strict';
    const h=wp.element.createElement, {useEffect,useState}=wp.element, {__}=wp.i18n;
    function Category({value,onChange}) {
        const [query,setQuery]=useState(''),[options,setOptions]=useState([]),[status,setStatus]=useState(''),[selected,setSelected]=useState(null);
        useEffect(()=>{
            const controller=new AbortController(); let current=true;
            const timer=setTimeout(()=>{
                setStatus('loading');
                const path='/wp/v2/categories?'+new URLSearchParams({per_page:'20',orderby:'name',order:'asc',search:query,_fields:'id,name'});
                const id=/^[1-9][0-9]{0,9}$/.test(value)?value:'';
                Promise.all([wp.apiFetch({path,signal:controller.signal}),id?wp.apiFetch({path:'/wp/v2/categories/'+id+'?_fields=id,name',signal:controller.signal}).catch(()=>null):Promise.resolve(null)]).then(([rows,item])=>{
                    if(!current)return;
                    setOptions(Array.isArray(rows)?rows.filter(x=>Number.isSafeInteger(x.id)&&typeof x.name==='string').map(x=>({value:String(x.id),label:x.name})):[]);
                    setSelected(item&&typeof item.name==='string'?{value:String(item.id),label:item.name}:null);setStatus('ready');
                }).catch(error=>{if(current&&error.name!=='AbortError')setStatus('error');});
            },250);
            return()=>{current=false;clearTimeout(timer);controller.abort();};
        },[query,value]);
        const list=[{value:'',label:__('All categories','video-share-vod')},...options];if(selected&&!list.some(x=>x.value===selected.value))list.push(selected);
        return h('div',{className:'vwvs-editor-category'},h(wp.components.ComboboxControl,{label:__('Find a category','video-share-vod'),value:value||'',options:list,onFilterValueChange:v=>setQuery(String(v).slice(0,100)),onChange:v=>{if(v!==null)onChange(v);},help:status==='loading'?__('Searching categories…','video-share-vod'):status==='error'?__('Category search is unavailable. The saved category is retained; use its ID below.','video-share-vod'):__('Search categories by name. A saved category stays selected while you search.','video-share-vod')}),h('details',null,h('summary',null,__('Use a category ID','video-share-vod')),h(wp.components.TextControl,{label:__('Category ID','video-share-vod'),value:value||'',onChange,help:__('Leave empty for all categories. Existing shortcode values remain supported.','video-share-vod')})));
    }
    window.vwvsEditorSearchV1={Category};
})(window.wp);
