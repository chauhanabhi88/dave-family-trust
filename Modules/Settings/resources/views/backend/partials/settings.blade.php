@php
$i = 0;
@endphp
@forelse ($elements as $group => $items)
@php
$group = trans($group);
$moduleName = str_replace(" ", "_", $group);
@endphp
<div class="accordion md-accordion" id="accordionEx" role="tablist" aria-multiselectable="true">
    <div class="card">
        <div class="card-header change-pointer collapsed" role="tab" id="headingOne1" data-toggle="collapse" data-target="#collapse_{{ $moduleName }}_{{ $i }}" aria-expanded="true">
            <a class="btn-tool">
                <h3 class="mb-0">{{ trans($group) }}</h3>
            </a>
            <div class="card-tools">
                <button type="button" class="btn btn-tool filterAccordian {{ ($i == 0) ? '' : 'collapsed' }}" aria-expanded="true" aria-controls="collapse_{{ $moduleName }}_{{ $i }}" data-toggle="collapse" data-target="#collapse_{{ $moduleName }}_{{ $i }}"></button>
            </div>
        </div>
        <!-- <a data-toggle="collapse" href="#collapse_{{ $moduleName }}_{{ $i }}">
            <div class="card-header" role="tab" id="headingOne1">
                <h3 class="ttl-filter">{{ trans($group) }}</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool filterAccordian {{ ($i == 0) ? '' : 'collapsed' }}" data-toggle="collapse" href="#collapse_{{ $moduleName }}_{{ $i }}" aria-expanded="true" aria-controls="collapse_{{ $moduleName }}_{{ $i }}"></button>
                </div>
            </div>
        </a> -->
        <div id="collapse_{{ $moduleName }}_{{ $i }}" class="collapse {{ ($i == 0) ? 'show' : '' }}" role="tabpanel" aria-labelledby="headingOne1" data-parent="#accordionEx">
            <div class="card-body table-responsive">
                <div class="col-lg-12">
                    @foreach($items as $fieldName => $item)
                    <div class="row">
                        <div class="col-md-4">
                        {{isset($item['label']) ? trans($item['label']) : $fieldName}}
                        </div>
                        <div class="col-md-8">
                            @php
                            //dd($item['label']);                            
                            //dd($fieldName);                            

                            if($item['storage'] == 'db') {
                            $value = (isset($settingData[$fieldName]) ? $settingData[$fieldName] : (isset($item['default']) ? $item['default'] : null));
                            } else {
                            $value = config($fieldName, (isset($item['default']) ? $item['default'] : null));
                            }
                            $storage = (isset($item['storage']) && $item['storage']) ? $item['storage'] : "";
                            $fieldName = ($item['storage'] == 'db') ? $fieldName : $item['env_key'];
                            @endphp
                            @if ($item['type'] == "text")


                            {{ normalText(sprintf("%s[%s][%s]", $storage, $module->getLowerName(), $fieldName),$item['label'], $errors,$value,["class" => "form-control","placeholder" => isset($item['placeholder']) ? trans($item['placeholder']) : null,
                            "hide_label" => true,
                            "append" => (isset($item['comment']) && $item['comment']) ? '<span class="setting_comment">'.trans($item['comment']).'</span>' : ""
                            ])}}
                            
                            @elseif($item['type'] == "number")
                            
                            
                            {{ normalNumber(sprintf("%s[%s][%s]", $storage, $module->getLowerName(), $fieldName),$item['label'],$errors, $value, (isset($item['min']) && $item['min']) ? $item['min'] : 0,(isset($item['max']) && $item['max']) ? $item['max'] : null,null,["class" => "form-control",
                            "placeholder" => isset($item['placeholder']) ? trans($item['placeholder']) : null,
                            "hide_label" => true,"append" => (isset($item['comment']) && $item['comment']) ? '<span class="setting_comment">'.trans($item['comment']).'</span>' : ""],
                            )}}

                            

                            @elseif($item['type'] == "select")
                            {{ normalSelect(sprintf("%s[%s][%s]", $storage, $module->getLowerName(), $fieldName),$item['label'],$errors, $item['options'],$value, ["class" => "custom-select","hide_label" => true])}} 

                            @elseif($item['type'] == "password")
                            @php
                                // Masked placeholder if value exists
                                $displayValue = $value ? '************' : '';
                            @endphp

                            {{ normalInputOfType(
                                'password',
                                sprintf("%s[%s][%s]", $storage, $module->getLowerName(), $fieldName),
                                $item['label'],
                                $errors,
                                $displayValue,
                                [
                                    "class" => "form-control",
                                    "placeholder" => isset($item['placeholder']) ? trans($item['placeholder']) : null,
                                    "hide_label" => true,
                                    "autocomplete" => "new-password",
                                    "append" => (isset($item['comment']) && $item['comment'])
                                        ? '<span class="setting_comment">'.trans($item['comment']).'</span>'
                                        : ""
                                ]
                            )}}

                            @elseif($item['type'] == "textarea")
                            {{ normalTextarea(sprintf("%s[%s][%s]", $storage, $module->getLowerName(), $fieldName),$item['label'],$errors, $value, [
                                "class" => "form-control",
                                "rows" => $item['rows'] ?? 3,
                                "placeholder" => isset($item['placeholder']) ? trans($item['placeholder']) : null,
                                "hide_label" => true,
                            ])}}
                            @if (!empty($item['comment']))
                            <span class="setting_comment">{{ trans($item['comment']) }}</span>
                            @endif

                            @elseif($item['type'] == "image")
                            <div class="setting-image-field">
                                @if (!empty($value))
                                <div class="mb-2">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($value) }}" alt="" style="max-height: 80px; max-width: 100%;">
                                </div>
                                @else
                                <p class="text-muted mb-2">{{ trans('settings::settings.labels.no_image') }}</p>
                                @endif
                                <input type="file" class="form-control-file" name="db_file[{{ $module->getLowerName() }}][{{ $fieldName }}]" accept="{{ isset($item['mimes']) ? collect(explode(',', $item['mimes']))->map(fn ($ext) => '.'.trim($ext))->implode(',') : 'image/*' }}">
                                @if (!empty($value))
                                <label class="mt-2 mb-0">
                                    <input type="checkbox" name="db_remove[{{ $module->getLowerName() }}][{{ $fieldName }}]" value="1">
                                    {{ trans('settings::settings.labels.remove_image') }}
                                </label>
                                @endif
                                @if (!empty($item['help']))
                                <span class="setting_comment d-block">{{ trans($item['help']) }}</span>
                                @endif
                            </div>
                        @endif



                        </div>
                    </div>                    
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@php
$i++;
@endphp
@empty
<p> {{ trans("core::core.messages.no_records") }} </p>
@endforelse