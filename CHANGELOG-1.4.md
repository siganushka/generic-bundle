# 更新日志

## 1.4.0 (未发布)

### 新增

- `GenericEntityRepository::prepareQuery()`，Query 执行前的统一预处理钩子，默认原样返回，可由业务仓库按需重写（如通过 `setFetchMode()` 声明默认关联加载策略）
- `CRUD` 集合列表 `getCollection()` 与 `index()` 在分页或取结果前统一经过 `prepareQuery()`，与既有 `createQueryBuilderWithOrderBy()`、`createEntityQueryBuilder()` 的分层保持一致
- `Doctrine\QueryFilterCriteriaFactory::create()`，将带有 `QueryFilter` 的查询 DTO 转换为 `Criteria`
- `GenericEntityRepository::createQueryBuilderWithQueryDto()`，按仓库默认排序创建 `QueryBuilder` 并应用 DTO 上的 `QueryFilter`

### 弃用

- `GenericEntityRepository::createCriteriaFromDto()`，改用 `QueryFilterCriteriaFactory::create()`，将在 2.0 移除
