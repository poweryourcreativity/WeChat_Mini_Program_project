 
var Apiurl = require("../../siteinfo.js"), app = getApp(),dataApi = require("../../provider/dataApi.js");
//p 是拼接路由用的
const defaultAvatarUrl = 'https://mmbiz.qpic.cn/mmbiz/icTdbqWNOwNRna42FI242Lcia07jQodd2FJGIYQfG0LAJGFxM4FbnQP6yfMxBgJ0F3YRqJCJ1aPAK2dQagdusBZg/0'
Page({
    data: {
        avatarUrl: defaultAvatarUrl,
        avatar:'',
        nickname: '',
        openid:  '',
        openkey:  '',
        isAgreed: false // 控制复选框状态
    },
    onShow: function() {},
    onLoad: function(e) {
        console.log(wx.getStorageSync("pid"),'分享人ID',Apiurl)
    },
    //上传头像功能  2023-11-24 日更新
    onChooseAvatar(e) {
        let that = this;
        const tempFilePaths = e.detail.avatarUrl;
        console.log(tempFilePaths,'图片临时路径')
        let url= Apiurl.siteroot+'?i='+Apiurl.acid+'&m=goouc_fullexam&do=UploadImg&a=wxapp&v'+Apiurl.version+'&c=entry&from=wxapp&sign=ffadcd0e805eb5ec72af381e465d930f'
        wx.uploadFile({
            // 修改上传头像的后台路由地址  http://aihaozhe.top  
            url: url, 
            // 后台先添加一个  UploadImg  方法
            filePath: tempFilePaths,
            name: 'file',
            formData: {
                'user': 'test'
            },
            success (res){
                let avatarUrl = JSON.parse(res.data)
                console.log(avatarUrl.data.all,'*********字符串转换城json格式的数据****************')
                that .setData({ avatarUrl: avatarUrl.data.all,avatar: avatarUrl.data.all, })
            }
        })   
    },
   //输入名字
    bindKeyInput: function (e) {
        this.setData({
          nickname: e.detail.value
        })
      },
    //提示窗
    alert: function(e, n) {
         wx.showModal({
            title: "提示",
            content: e,
            showCancel: !1,
            success: function(t) {
                t.confirm && "function" == typeof confirm && n();
            }
        });
    },
    // 点击登录获取表单名字
    getUserProfile(e) {  
        const nickname = e.detail.value.nickname;  
        this.setData({ nickname }); 
        console.log(nickname)
        this.getUserInfo();
      } ,
    //将数据更新到数据库  
    getUserInfo: function(e) {
        var o = this;
        if(o.data.avatar==''){
            o.alert("请求上传头像");return
        }else if (o.data.nickname ==''){
            o.alert("请填写用户名");return
        }
        // else if(o.data.isAgreed == false){
        //     o.alert("请勾选我已阅读");return
        // }
        wx.login({// 获取cod
            success (res) {
              if (res.code) {//发起网络请求  获取CODE
                let user = {
                    'nickname': o.data.nickname,  //更新名字
                    'avatarUrl': o.data.avatarUrl,//更新头像
                    'code':res.code,//用户CODE
                    'pid': wx.getStorageSync("pid")//分享人ID
                }
                //查询用户信息 并更新用户信息   后台新增一个 GetUserInfo 方法
                // let url= 'https://zl.aihaozhe.top/app/index.php?i=2&m=sell_dreams&do=api.Users.getUserInfo&a=wxapp&v=1.0.34&c=entry'
                let url= Apiurl.siteroot+'?i='+Apiurl.acid+'&m=goouc_fullexam&do=Login&a=wxapp&v'+Apiurl.version+'&c=entry&from=wxapp&sign=ffadcd0e805eb5ec72af381e465d930f'
       
                wx.request({
                    'url': url,//访问的是wxapp.php接口文件   
                    'data': user,
                    'method': "POST",
                    success(res) {
                        // 获取用户ID再次查询
                        wx.setStorageSync("uid",  res.data.data.uid), 
                        dataApi.userinfo({
                            uid: res.data.data.uid,
                            op: "getinfo"
                        }).then(function(t) {
                            console.log( t.data,'****************更新了用户信息***************')
                             wx.setStorageSync("userinfo", t.data.info), console.log(t.data.info.phone), 
                            wx.reLaunch({
                                url: "../home/home"
                            });
                        }).catch(function(t) {
                            console.log(t);
                        }), wx.hideLoading();
                    }
                })
            //发送后台请求，吧数据更新到数据库
              } else {
                console.log('登录失败！' + res.errMsg)
              }
            }
          }) 
    },
    //暂时不登录
    close: function() {
        console.log('暂时不登录')
        // wx.switchTab({
        //     url: "../index/index"  
        // }) 
        //  在C页面内 navigateBack，将返回A页面
        const pages = getCurrentPages();  
        const delta =1;  // 返回首页  
        wx.navigateBack({ delta }); 
    },

    //阅读说明
    goHome2: function() {
        wx.navigateTo({
            url: "/pages/shuoming/shuoming"
        });
    },

    // 勾选阅读说明
    CheckboxChange: function(e) {
        console.log(e)
        this.setData({ 
            isAgreed: !this.data.isAgreed 
        })
    },


});