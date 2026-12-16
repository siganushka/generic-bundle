# 分页

通过 `PageQueryDto` 声明分页参数，由 `PageQueryValueResolver` 从查询字符串解析后注入控制器，调用 `PaginatorInterface::paginate()` 时显式传入页码与条数。

### 基本用法

```php
use Siganushka\GenericBundle\Dto\PageQueryDto;

#[Route('/products', methods: 'GET')]
public function getCollection(PageQueryDto $page): JsonResponse
{
    $pagination = $this->paginator->paginate($query, $page->page, $page->size);
}
```

### 参数

| 参数 | 说明 |
| --- | --- |
| `page` | 页码，缺省 `1`，小于 `1` 时按 `1` 处理 |
| `size` | 每页条数，缺省 `null`；为 `null` 时交由 `knp_paginator.default_options.default_limit` 决定，超出上限时按上限处理 |

### 自定义参数名与边界

```php
use Siganushka\GenericBundle\Attribute\MapPageQuery;

public function getCollection(
    #[MapPageQuery(pageName: 'p', sizeName: 'per_page', defaultSize: 25, maxSize: 50)]
    PageQueryDto $page,
): JsonResponse
```

| 选项 | 默认值 | 说明 |
| --- | --- | --- |
| `pageName` | `page` | 页码参数名，安装 `knplabs/knp-paginator-bundle` 时取 `knp_paginator.page_name` |
| `sizeName` | `size` | 每页条数参数名 |
| `defaultSize` | `null` | 未传条数时的每页条数，仅能通过该属性指定 |
| `maxSize` | `100` | 每页条数上限，**覆盖**全局值而非取最小值，因此可以放宽 |

### 配置层级

接口级优先于项目级，两者都未指定时由 `Knp` 兜底：

1. 接口级：参数上的 `#[MapPageQuery]`
2. 项目级：覆盖 `PageQueryValueResolver` 的构造参数

```yaml
services:
    siganushka_generic.page_query_value_resolver:
        arguments:
            $pageName: page
            $sizeName: size
            $maxSize: 50
```

3. 兜底：`size` 为 `null` 时由 `knp_paginator.default_options.default_limit` 决定每页条数

### 行为约定

- 分页参数只做边界收紧，不抛异常：非数字、`0`、负数都会被夹到合法值
- `size` 为 `null` 时原样传递给 `paginate()`，由 `Knp` 兜底，此时不会写入任何默认值
- 页码没有上限，越界行为由 `knp_paginator.default_options.page_out_of_range` 决定（默认 `ignore`，返回空集合）
- 新接口只认 `size`，`limit` 不再作为别名

### 与旧方式的关系

`DecoratingKnpPaginator` 仍装饰 `knp_paginator`（已标记 `@deprecated`，将在 2.0 移除）。零参调用 `paginate($target)` 的存量接口继续由它从查询字符串解析页码与条数，并对条数做 100 条上限截断，行为与之前一致。新代码请使用注入 `PageQueryDto` 的方式：

```php
// 存量写法，勿在新代码中使用
$paginator->paginate($query);
```
