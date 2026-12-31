# 升级下载版（GitHub）

（特意与 Marketplace 用户指南分开：Marketplace 版不含升级代码，其文档不提升级。）

如果你是从 GitHub 下载安装的模块（目录 `app/code/GetDropFlow/FreeShippingBar`），设置页顶部有一张**更新**卡片（Stores > Configuration > Sales > Free Shipping Progress Bar）。
1. 点**检查更新**。这是模块唯一会联网的时刻：它读取 GitHub 上公开的版本信息（普通请求，不发送任何店铺信息）。结果会记住 6 小时；10 分钟后可再次检查。
2. 如果有新版本，会显示更新内容。点**立即升级（一键）**并确认。
3. 保持页面打开。卡片会按你后台的语言显示步骤：下载并校验文件（大小、校验和、作者签名）、备份当前版本、让店铺进入维护模式几分钟、安装、检查结果、退出维护模式。
4. 任何一步失败，旧版本会自动放回，卡片会说明。如果连放回也失败，店铺会停在维护模式，卡片会显示恢复步骤（把文件夹 `var/getdropflow_fsb_upgrade/previous-FreeShippingBar` 改回 `app/code/GetDropFlow/FreeShippingBar`，然后执行 `bin/magento setup:upgrade`、`setup:di:compile`、`setup:static-content:deploy -f`、`cache:flush`、`maintenance:disable`）。
   - 如果卡片提示“店铺正在维护模式”（服务器返回 503，且你的后台 IP 不在豁免名单里），这也是正常的：等几分钟，或把你的 IP 加入豁免。
   - 店铺处于维护模式的几分钟里，后台无法应答，卡片会显示“店铺在维护模式……将自动继续”并等待，这是正常的。
   - 如果卡片说升级停在“店铺还没有任何改动之前”（例如下载损坏、校验和不对、磁盘不足），说明店铺没有被动过，卡片会写明原因。
   - 如果 30 秒内进程没有启动，卡片会提示，并且什么都不改。常见原因：服务器不允许后台命令，或没有与网站相同版本的 PHP。
5. **如果升级中途被打断**（断电、服务器重启、进程被杀），店铺可能停在维护模式。模块会自己放回旧版本：Magento 的 cron 每分钟检查一次是否有已死的升级，恢复旧文件、退出维护模式并清理残留。你也可以在服务器上立刻执行：
   ```
   php bin/magento getdropflow:fsb:upgrade --recover
   ```
   请使用与网站相同的 PHP 版本（例如 `php8.3 bin/magento ...`）。如果开始前店铺就在维护模式，它会保持原样。
6. 如果卡片说你的服务器无法一键升级（例如用 Composer 安装、文件夹不可写、命令被禁止），会写明原因。这时请手动升级：下载新的 `free-shipping-bar-direct.zip`，替换文件夹，**删除本模块旧的静态文件**（`rm -rf pub/static/*/*/*/*/GetDropFlow_FreeShippingBar var/view_preprocessed/pub/static/*/*/*/*/GetDropFlow_FreeShippingBar`；`setup:static-content:deploy -f` 不会覆盖同名的旧文件，不删的话后台和前台会继续用旧的 JS/CSS），再执行上面同样的命令。手动部署静态文件时，要写上所有店铺视图**以及所有管理员用户**用到的语言（例如 `setup:static-content:deploy -f en_US es_ES zh_Hans_CN`）；漏掉某种语言，该语言下模块的脚本会 404。一键升级会自动做这一步（也会包含管理员用户的语言）。你的设置会保留。
7. 从 1.1.0 一键升级到 1.2.0？这一跳由 1.1.0 的旧代码执行，无法自己清除旧静态文件（1.2.0 已给有改动的脚本换了新文件名，所以无害）。升级后如果设置页的卡片显示异常，请重新部署静态文件：`bin/magento setup:static-content:deploy -f && bin/magento cache:flush`。**生产模式下，如果某个管理员的界面语言不是 en_US 也不是任何店铺语言（例如 es_ES 或 zh_Hans_CN）：**1.1.0 的旧代码只部署 en_US 和店铺语言，该管理员的设置页加载不到新的卡片脚本（404），会显示一句提示而不是卡片；模块和免运费条本身照常工作。请执行一次 `bin/magento setup:static-content:deploy -f en_US <所有店铺和管理员用到的语言>`（例如 `en_US es_ES zh_Hans_CN`）和 `bin/magento cache:flush`。只有这一次升级需要；从 1.2.0 起，升级会自己包含管理员语言。
8. 一键升级到 1.2.2？这一跳由已安装的 1.2.1 引擎执行。如果之后使用 es_ES 或 zh_Hans_CN 的管理员看到“更新”“授权”“使用统计”三张卡空白，执行一次 `bin/magento setup:static-content:deploy -f en_US es_ES zh_Hans_CN` 和 `bin/magento cache:flush`。从 1.2.2 起，每次一键升级都会自动为所有店铺、管理员和插件自带的语言部署静态文件。
第一次安装总是手动的；一键升级从下一个版本起可用。Hyvä 兼容模块需要手动升级（替换它的文件夹，同样删除 `pub/static` 与 `var/view_preprocessed/pub/static` 下的 `GetDropFlow_FreeShippingBarHyva`，再执行同样的命令）。

## 谁可以升级（权限）
一键升级会替换模块代码，所以它有自己单独的权限，和设置页权限分开：**System > Permissions > User Roles > Role Resources > Free Shipping Progress Bar > “升级免运费进度条（会替换模块代码）”**。角色没有这项权限的管理员，根本看不到**更新**卡片和**立即升级**按钮，升级接口也会返回“拒绝访问”。授权卡片（登录授权 / 断开）只需要普通的设置页权限。升级到带有这项权限的版本后，请把它授予需要升级的角色（拥有全部权限的管理员自动拥有）。

## 每个版本的两个包
- `getdropflow-module-free-shipping-bar-<版本号>-direct.zip`：手动安装包，用于新店铺（解压到 `app/code/GetDropFlow/`，执行 `bin/magento setup:upgrade`）。
- `getdropflow-module-free-shipping-bar-<版本号>-upgrade.zip`：升级包，用于已装此模块的店铺（相同的模块文件加 `UPGRADE.txt`）。**立即升级（一键）**按钮会替你完成；手动的话，用新文件夹替换旧文件夹，再执行第 6 步的命令。
- `getdropflow-module-free-shipping-bar-hyva-<版本号>-direct.zip` 和 `...-hyva-<版本号>-upgrade.zip`：Hyvä 兼容模块的同样两个包（仅 Hyvä 主题的店铺需要）。手动升级主模块时，也请替换 Hyvä 模块文件夹。
- `SHA256SUMS.txt` 列出每个 zip 的校验和。安装前先核对：`sha256sum -c SHA256SUMS.txt`（Windows：`certutil -hashfile <文件> SHA256`）。

## 卸载下载版
如果你是用 zip 安装的（解压到 `app/code/GetDropFlow/FreeShippingBar`，不是 Composer），请这样卸载（已在真实店铺实测）：
```
bin/magento module:disable GetDropFlow_FreeShippingBar
bin/magento setup:upgrade
bin/magento setup:di:compile
rm -rf app/code/GetDropFlow/FreeShippingBar
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f en_US es_ES
bin/magento cache:flush
```
装了 Hyvä 兼容模块的话，先执行 `bin/magento module:disable GetDropFlow_FreeShippingBarHyva`，并把 `app/code/GetDropFlow/FreeShippingBarHyva` 也删掉。**生产模式下 `setup:static-content:deploy -f` 这一步必须做。** 卸载模块会把 `pub/static` 清空；如果不做静态文件部署和最后的 `cache:flush`，前台**和**后台都会报 500 错误（"Unable to retrieve deployment version of static files from the file system"）。把命令里的 `en_US es_ES` 换成你所有店铺视图**以及所有管理员用户**用到的语言（管理员界面语言漏掉的话，该语言的后台页面会出问题）。开发者模式下 `setup:di:compile` 和静态文件部署都可以不做。

**卸载后会留下的内容**（Magento 的正常行为，没有害处，重新安装时会继续使用）：
- `app/etc/config.php` 里留下一行 `'GetDropFlow_FreeShippingBar' => 0,`（装过 Hyvä 模块的话还有 `'GetDropFlow_FreeShippingBarHyva' => 0,`）。
- 数据库表 `core_config_data` 里留下约 16 行 `path` 以 `getdropflow_fsb/` 开头的记录（你保存过的设置）。

想彻底清理（可选；先备份 `app/etc/config.php` 并导出数据库，清理后再执行 `bin/magento cache:flush`）：把 `config.php` 里这些 `=> 0` 的行删掉，并在数据库里执行 `DELETE FROM core_config_data WHERE path LIKE 'getdropflow\_fsb/%';`。执行后你的设置就彻底没有了。
