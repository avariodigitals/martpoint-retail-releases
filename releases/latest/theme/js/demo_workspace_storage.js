/* Browser state belongs to a single disposable demo generation. */
(function () {
  'use strict';
  var match = location.pathname.match(/^\/demo-runs\/([a-f0-9]{32})\//);
  if (!match || window.__mpDemoStorage) return;
  var prefix = 'mpd:' + match[1] + ':';
  function storage(native) {
    function keys() { var out=[]; for(var i=0;i<native.length;i++){var key=native.key(i);if(key.indexOf(prefix)===0)out.push(key.slice(prefix.length));}return out; }
    var methods={getItem:function(key){return native.getItem(prefix+key);},setItem:function(key,value){native.setItem(prefix+key,value);},removeItem:function(key){native.removeItem(prefix+key);},clear:function(){keys().forEach(function(key){native.removeItem(prefix+key);});},key:function(index){return keys()[index]||null;}};
    return new Proxy({}, {get:function(target,key){if(key==='length')return keys().length;if(Object.prototype.hasOwnProperty.call(methods,key))return methods[key];if(typeof key==='symbol')return undefined;return methods.getItem(key);},set:function(target,key,value){methods.setItem(key,value);return true;},deleteProperty:function(target,key){methods.removeItem(key);return true;},ownKeys:keys,getOwnPropertyDescriptor:function(target,key){if(methods.getItem(key)!==null)return {enumerable:true,configurable:true,writable:true,value:methods.getItem(key)};}});
  }
  try {
    Object.defineProperty(window,'localStorage',{value:storage(window.localStorage),configurable:true});
    Object.defineProperty(window,'sessionStorage',{value:storage(window.sessionStorage),configurable:true});
    if(window.indexedDB){
      var nativeDB=window.indexedDB;
      Object.defineProperty(window,'indexedDB',{value:new Proxy(nativeDB,{get:function(target,key){
        if(key==='open')return function(name,version){return version===undefined?target.open(prefix+name):target.open(prefix+name,version);};
        if(key==='deleteDatabase')return function(name){return target.deleteDatabase(prefix+name);};
        if(key==='databases')return async function(){var databases=await target.databases();return databases.filter(function(db){return db.name.indexOf(prefix)===0;}).map(function(db){return {name:db.name.slice(prefix.length),version:db.version};});};
        var value=target[key];return typeof value==='function'?value.bind(target):value;
      }}),configurable:true});
    }
    if(window.BroadcastChannel){var NativeChannel=window.BroadcastChannel;window.BroadcastChannel=function(name){return new NativeChannel(prefix+name);};}
    window.__mpDemoStorage=true;
  } catch(error) {
    document.addEventListener('DOMContentLoaded',function(){document.body.textContent='This browser cannot isolate demo storage. Open this demo in a supported browser.';});
    throw error;
  }
})();
