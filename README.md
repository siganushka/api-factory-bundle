# API Factory Bundle

将 [siganushka/api-factory](https://github.com/siganushka/api-factory) 及各个 API 实现包（alipay / wechat / wxpay / github）集成到 Symfony，提供配置、服务注册与基于 OAuth 的安全认证器。

### 安装

```bash
$ composer require siganushka/api-factory-bundle
```

按需安装需要的 API 包（只需安装用到的）：

```bash
$ composer require siganushka/wxpay-api
```

> 未安装的 API 包对应的配置节点会被自动跳过，不会导致容器编译失败。

### 配置

```yaml
# ./config/packages/siganushka_api_factory.yaml

siganushka_api_factory:
    wxpay:
        appid: 'wx1234567890'
        mchid: '1900000109'
        mchkey: 'your_mchkey'
        mch_client_cert: '%kernel.project_dir%/var/cert/apiclient_cert.pem'
        mch_client_key: '%kernel.project_dir%/var/cert/apiclient_key.pem'
```

每个 API 包的配置节点支持三种写法：

**单配置（最简）**

```yaml
siganushka_api_factory:
    wxpay:
        appid: 'wx1234567890'
        mchid: '1900000109'
        mchkey: 'your_mchkey'
```

**多配置**

```yaml
siganushka_api_factory:
    github:
        default_configuration: app_one
        configurations:
            app_one:
                client_id: 'app_one_client_id'
                client_secret: 'app_one_client_secret'
            app_two:
                client_id: 'app_two_client_id'
                client_secret: 'app_two_client_secret'
```

**关闭某个包**

```yaml
siganushka_api_factory:
    github:
        enabled: false
```

> 同时定义多个配置时必须指定 `default_configuration`，否则会抛出配置异常。

### 服务

启用某个包的配置后，该包下的请求类会自动注册为服务，可直接依赖注入：

```php
namespace App\Controller;

use Siganushka\ApiFactory\Wxpay\Unifiedorder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class DefaultController extends AbstractController
{
    public function index(Unifiedorder $unifiedorder): Response
    {
        return $this->json($unifiedorder->send([
            'body' => '测试订单',
            'out_trade_no' => uniqid(),
            'total_fee' => 1,
            'notify_url' => 'https://example.com/pay/notify',
            'trade_type' => 'JSAPI',
            'openid' => 'oUpF8uMuAJO_M2pxb1Q9zNjWeS6o',
        ]));
    }
}
```

查看所有服务

```bash
$ php bin/console debug:container Siganushka\\ApiFactory\\Wxpay
```

### 多配置注入

- 默认配置以 API 包的 `Configuration` 类为其别名（如 `Siganushka\ApiFactory\Wxpay\Configuration`）
- 具名配置可通过参数别名注入，例如 `$appOneConfiguration`、`$appTwoConfiguration`

```php
use Siganushka\ApiFactory\Github\Configuration as GithubConfiguration;

final class GithubService
{
    public function __construct(private readonly GithubConfiguration $appTwoConfiguration)
    {
    }
}
```

### 安全认证器

安装 `symfony/security-bundle` 后，会注册以下认证器工厂：

| 名称             | 对应 API 包 | 默认 check_path        |
| ---------------- | ----------- | ---------------------- |
| `github`         | github-api  | `/login/github`        |
| `wechat_mp`      | wechat-api  | `/login/wechat/mp`     |
| `wechat_open`    | wechat-api  | `/login/wechat/open`   |
| `wechat_miniapp` | wechat-api  | `/login/wechat/miniapp`|

通用配置项：

| 配置项               | 默认值                   | 说明                                   |
| -------------------- | ------------------------ | -------------------------------------- |
| `check_path`         | 见上表                   | 回调地址，认证器在该路径上生效         |
| `success_path`       | `/`                      | 认证成功后的跳转地址                   |
| `failure_path`       | `/`                      | 认证失败后的跳转地址                   |
| `code_parameter`     | `code`                   | 授权码参数名                           |
| `state_parameter`    | `state`                  | state 参数名                           |
| `state_enabled`      | `true`                   | 是否校验 state（CSRF token）           |
| `user_persister`     | `NullUserPersister`      | 用户不存在时用于创建用户的持久化服务   |
| `configuration`      | 默认配置                 | 指定使用哪个具名配置（服务 ID）        |

以 GitHub 为例：

```yaml
# ./config/packages/security.yaml

security:
    firewalls:
        main:
            github:
                check_path: /login/github
                success_path: /
                failure_path: /
                user_persister: App\Security\UserPersister
                # 授权参数（各包支持项不同）
                scope: read:user
                # state_enabled: false
                # state_parameter: state
```

认证流程：

1. 未登录访问受保护资源 → 跳转到第三方授权页（自动附加 state）
2. 回调到 `check_path`，`ApiFactoryAuthenticator` 校验 state、用 `code` 换取用户标识与属性
3. 先通过 `user_provider` 查找用户，抛出 `UserNotFoundException` 时交由 `user_persister` 创建
4. 成功/失败后按 `success_path` / `failure_path` 跳转

### 事件

| 事件类                                              | 事件名                                    |
| --------------------------------------------------- | ----------------------------------------- |
| `Event\AuthenticationSuccessEvent`                  | `<认证器 FQCN>.authentication_success`    |
| `Event\AuthenticationFailureEvent`                  | `<认证器 FQCN>.authentication_failure`    |

```php
namespace App\EventListener;

use Siganushka\ApiFactoryBundle\Event\AuthenticationSuccessEvent;
use Siganushka\ApiFactoryBundle\Security\Http\Authenticator\GithubAuthenticator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// 事件以「认证器类名」为后缀派发，必须用 getName() 生成事件名
#[AsEventListener(event: 'Siganushka\ApiFactoryBundle\Security\Http\Authenticator\GithubAuthenticator.authentication_success')]
final class GithubAuthenticationSuccessListener
{
    public function __invoke(AuthenticationSuccessEvent $event): void
    {
        // $event->getRequest() / getResponse() / getToken()
        // 可通过 $event->setResponse() 自定义响应
    }
}
```

事件名可用 `AuthenticationSuccessEvent::getName(GithubAuthenticator::class)` 生成（等价于 `<认证器 FQCN>.authentication_success`）。

### 自定义用户持久化

```php
namespace App\Security;

use Siganushka\ApiFactoryBundle\Security\Core\User\UserPersisterInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class UserPersister implements UserPersisterInterface
{
    public function persist(string $userIdentifier, array $attributes): ?UserInterface
    {
        // 根据第三方返回的属性创建本地用户
    }
}
