(function () {
    var module_routes = [
    {
        "uri": "ddchat\/ajax",
        "name": "ddchatextended.ajax"
    }
];

    if (typeof(laroute) != "undefined") {
        laroute.add_routes(module_routes);
    } else {
        console.log('laroute not initialized, can not add module routes:');
        console.log(module_routes);
    }
})();