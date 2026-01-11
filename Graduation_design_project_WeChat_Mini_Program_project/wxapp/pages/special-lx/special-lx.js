var app = getApp(), dataApi = require("../../provider/dataApi.js"), pipe = require("../../provider/pipe.js");

Page({
    data: {
        title: "",
        statusBarHeight: "",
        titleBarHeight: "",
        list: [],
        parmas: {},
        isloading: !0,
        pay_open: "",
        freenum: "",
        show: !1,
        item: {},
        total_num: 0
    },
    onLoad: function(t) {
        this.setData({
            statusBarHeight: getApp().globalData.statusBarHeight,
            titleBarHeight: getApp().globalData.titleBarHeight,
            title: app.globalData.title
        }), console.log(t), this.getSequence();
    },
    goBack: function() {
        wx.navigateBack({
            delta: 1
        });
    },
    goLx: function(t) {
        var a = t.currentTarget.dataset.item;
        this.setData({
            item: a,
            total_num: a.total_num
        }), app.globalData.id = t.currentTarget.id, 1 == this.data.pay_open && 1 != a.is_can || 1 != this.data.pay_open && 1 != a.is_can ? this.setData({
            show: !0
        }) : wx.navigateTo({
            url: "../practice/practice"
        });
    },
    tryAnswer: function() {
        wx.navigateTo({
            url: "../practice/practice"
        });
    },
    cancel: function() {
        this.setData({
            show: !1
        });
    },
    goPay: function() {
        var e = this;
        dataApi.wxPay({
            uid: wx.getStorageSync("uid"),
            id: this.data.item.id,
            type: "1"
        }).then(function(t) {
            console.log(t);
            var a = e;
            wx.requestPayment({
                timeStamp: String(t.data.timeStamp),
                nonceStr: t.data.nonceStr,
                package: t.data.package,
                signType: t.data.signType,
                paySign: t.data.paySign,
                success: function(t) {
                    wx.showToast({
                        icon: "success",
                        title: "支付成功"
                    }), a.setData({
                        show: !1
                    }), a.getSequence();
                },
                fail: function(t) {
                    wx.showToast({
                        icon: "none",
                        title: "支付失败,请重试~"
                    });
                }
            });
        }).catch(function(t) {
            console.log(t);
        });
    },
    getSequence: function() {
        var a = this;
        app.globalData.op = "special", dataApi.sequence({
            uid: wx.getStorageSync("uid"),
            op: "getallspecial"
        }).then(function(t) {
            console.log(t), t.data.list && a.setData({
                list: t.data.list,
                isloading: !1,
                pay_open: t.data.pay_open,
                freenum: t.data.freenum
            });
        }).catch(function(t) {
            console.log(t);
        });
    },
    getErr: function() {
        var a = this, i = this.data.parmas.id;
        dataApi.myerrList({
            uid: wx.getStorageSync("uid")
        }).then(function(t) {
            var e = [];
            t.data.knowledge_list.map(function(t, a) {
                t.pid == i && e.push(t);
            }), console.log(e), a.setData({
                list: e,
                isloading: !1
            });
        }).catch(function(t) {
            console.log(t);
        });
    },
    onShareAppMessage: function() {}
});