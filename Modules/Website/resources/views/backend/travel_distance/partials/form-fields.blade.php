{{ normalText('travel_distance[city]', 'website::travel_distance.labels.city', $errors, $model->city ?? null, ['class' => 'form-control required', 'maxlength' => 100]) }}
{{ normalNumber('travel_distance[distance_km]', 'website::travel_distance.labels.distance_km', $errors, $model->distance_km ?? null, 1, 5000, null, ['class' => 'form-control required']) }}
{{ normalNumber('travel_distance[sort_order]', 'website::travel_distance.labels.sort_order', $errors, $model->sort_order ?? 0, 0, null, null, ['class' => 'form-control']) }}
{{ normalSelect('travel_distance[status]', 'website::travel_distance.labels.status', $errors, $statusOptions, $model->status ?? config('core.enabled'), ['class' => 'custom-select required']) }}
