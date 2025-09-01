<?php

namespace App\Database\Eloquent\Relations;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Arr;

class FilteredMorphTo extends MorphTo
{
    /**
     * The type of the polymorphic relation.
     *
     * @var array[]
     */
    protected $filter;

    /**
     * Create a new morph to relationship instance.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  \Illuminate\Database\Eloquent\Model  $parent
     * @param  string  $foreignKey
     * @param  string  $ownerKey
     * @param  string  $type
     * @param  string  $relation
     * @return void
     */
    public function __construct(Model $parent, $foreignKey, $ownerKey, $type, $relation, $filter = null)
    {
        if (!is_array($filter)) {
            $filter = Arr::wrap($filter);
        }

        $this->filter = array_flip($filter);

        $query = $this->buildQuery($parent, $type);

        parent::__construct($query, $parent, $foreignKey, $ownerKey, $type, $relation);
    }

    /**
     * Build the query for the morph to relationship.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $parent
     * @param  string  $morphType
     * @return \Illuminate\Database\Eloquent\Builder
     */
    protected function buildQuery(Model $parent, $morphType)
    {
        if (empty($class = $parent->{$morphType})) {
            $query = $parent->newQuery()->setEagerLoads([]);
        } else {
            $relatedClass = $parent::getActualClassNameForMorph($class);
            $related = new $relatedClass;

            if (! $related->getConnectionName()) {
                $related->setConnection($parent->getConnectionName());
            }

            $query = $related->newQuery();
            if (!isset($this->filter[$parent->{$morphType}])) {
                $query->whereRaw('FALSE');
            }
        }

        return $query;
    }

    /**
     * Build a dictionary with the models.
     *
     * @param  \Illuminate\Database\Eloquent\Collection  $models
     * @return void
     */
    protected function buildDictionary(Collection $models)
    {
        foreach ($models as $model) {
            if ($model->{$this->morphType} && isset($this->filter[$model->{$this->morphType}])) {
                $this->dictionary[$model->{$this->morphType}][$model->{$this->foreignKey}][] = $model;
            }
        }
    }

    /**
     * Get the results of the relationship.
     *
     * @return mixed
     */
    public function getResults()
    {
        if (
            is_null($this->child->{$this->foreignKey}) ||
            !isset($this->filter[$this->child->{$this->morphType}])
        ) {
            return $this->getDefaultFor($this->parent);
        }

        return $this->query->first() ?: $this->getDefaultFor($this->parent);
    }
}