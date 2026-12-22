# 更新日志

## 1.3.0 (2026-12-22)

### 新增

- 安全认证器支持 `state_parameter`、`state_enabled` 配置项（默认 `state` / `true`），可关闭 state（CSRF）校验
- 认证器工厂支持透传各 API 包的授权参数（如 GitHub 的 `login`、`scope`、`code_challenge`，微信的 `scope` 等）
- 大量单元测试（认证器、认证器工厂、事件、`ResolverConfiguratorPass`、编译流程）

### 变更

- `AuthenticationSuccessEvent::getAuthenticator()` / `AuthenticationFailureEvent::getAuthenticator()` 更名为 `getName()`
- 包别名字规范化逻辑移除，配置节点别名直接使用 `github`、`wechat`、`wxpay`、`alipay`
- 认证器与认证器工厂重构，配置项（`check_path`、`success_path`、`failure_path`、`code_parameter`、`user_persister`、`configuration` 等）统一由 `ApiFactoryAuthenticatorFactory` 处理
- 依赖 `siganushka/api-factory: ^1.3`

### 移除

- 移除 `composer-runtime-api` 依赖

### 修复

- 认证器构造时现在会克隆共享的请求对象再扩展配置，避免污染共享服务实例
- 生成的授权地址在已带 `#fragment` 时，state 参数被追加到 fragment 之后的问题

> 本版本包含事件方法更名（BC），升级步骤见 `UPGRADE-1.3.md`。
