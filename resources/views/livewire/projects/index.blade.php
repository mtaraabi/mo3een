<div class="mx-auto max-w-5xl px-6 py-6">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">المشاريع</h1>
        @can('create', \App\Models\Project::class)
            <x-button variant="primary" wire:click="$set('showCreate', true)">
                <x-icon name="plus" class="size-4" /> مشروع جديد
            </x-button>
        @endcan
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($this->projects as $project)
            <a href="{{ route('projects.show', $project) }}" wire:navigate wire:key="project-{{ $project->id }}"
                class="group rounded-xl border border-slate-200 dark:border-slate-800 p-4 transition hover:border-slate-300 dark:hover:border-slate-600 hover:shadow-sm">
                <div class="flex items-center gap-2">
                    <span class="size-3 rounded-[4px] {{ $project->color->dotClasses() }}"></span>
                    <span class="truncate font-medium text-slate-900 dark:text-slate-100">{{ $project->name }}</span>
                    @unless ($project->isPublic())
                        <x-icon name="lock" class="size-4 text-slate-400 dark:text-slate-500" title="خاص" />
                    @endunless
                </div>
                @if ($project->description)
                    <p class="mt-2 line-clamp-2 text-sm text-slate-500 dark:text-slate-400">{{ $project->description }}</p>
                @endif
                <div class="mt-4 flex items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                    <span>{{ $project->open_tasks_count }} مهمة مفتوحة</span>
                    @if ($project->overdue_tasks_count > 0)
                        <span class="text-rose-600 dark:text-rose-400">{{ $project->overdue_tasks_count }} متأخرة</span>
                    @endif
                    <x-avatars :users="$project->members" class="ms-auto" />
                </div>
            </a>
        @empty
            <div class="col-span-full rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center">
                <p class="font-medium text-slate-800 dark:text-slate-200">ابدأ أول مشروع</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">المشروع يجمع المهام والأقسام وفريق العمل في مكان واحد.</p>
            </div>
        @endforelse
    </div>

    <x-modal name="showCreate" title="مشروع جديد">
        <form wire:submit="create" class="space-y-4">
            <div>
                <x-input-label for="name">اسم المشروع</x-input-label>
                <input wire:model="name" id="name" type="text" placeholder="RMS 4 — تحسينات" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                <x-input-error for="name" />
            </div>

            <div>
                <x-input-label for="description">وصف مختصر</x-input-label>
                <textarea wire:model="description" id="description" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none"></textarea>
            </div>

            <div>
                <x-input-label>اللون</x-input-label>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Enums\Color::cases() as $option)
                        <button type="button" wire:click="$set('color', '{{ $option->value }}')" wire:key="color-{{ $option->value }}"
                            @class(['size-7 rounded-full ring-offset-2', $option->dotClasses(), 'ring-2 ring-primary-600 dark:ring-primary-400 dark:ring-offset-slate-900' => $color === $option->value])
                            aria-label="{{ $option->value }}"></button>
                    @endforeach
                </div>
            </div>

            <div>
                <x-input-label>من يشوف المشروع؟</x-input-label>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (\App\Enums\ProjectVisibility::cases() as $option)
                        <label wire:key="visibility-{{ $option->value }}" @class(['flex cursor-pointer items-start gap-2 rounded-lg border p-3 text-sm', 'border-primary-600 bg-primary-50 dark:border-primary-400 dark:bg-primary-500/10' => $visibility === $option->value, 'border-slate-200 dark:border-slate-800' => $visibility !== $option->value])>
                            <input type="radio" wire:model.live="visibility" value="{{ $option->value }}" class="mt-0.5">
                            <span>
                                <span class="flex items-center gap-1 font-medium">
                                    <x-icon :name="$option === \App\Enums\ProjectVisibility::Public ? 'globe' : 'lock'" class="size-4" />
                                    {{ $option === \App\Enums\ProjectVisibility::Public ? 'عام' : 'خاص' }}
                                </span>
                                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $option === \App\Enums\ProjectVisibility::Public ? 'يشوفه كل الموظفين' : 'أنت والأعضاء اللي تضيفهم فقط' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label for="template">الأقسام</x-input-label>
                    <select wire:model="template" id="template" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                        @foreach (\App\Models\Project::TEMPLATES as $key => $option)
                            <option value="{{ $key }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="defaultView">العرض الافتراضي</x-input-label>
                    <select wire:model="defaultView" id="defaultView" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                        <option value="list">List</option>
                        <option value="board">Board</option>
                        <option value="calendar">Calendar</option>
                    </select>
                </div>
            </div>
            <p class="-mt-2 text-xs text-slate-500 dark:text-slate-400">
                {{ implode(' · ', \App\Models\Project::TEMPLATES[$template]['sections'] ?? []) }}
            </p>

            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" wire:model="reviewRequired" class="mt-0.5 rounded border-slate-300 dark:border-slate-700">
                <span>
                    <span class="font-medium">المهام تحتاج مراجعة قبل الإنهاء</span>
                    <span class="block text-xs text-slate-500 dark:text-slate-400">ما يقدر يحوّل المهمة لـ"منتهي" إلا مالك المشروع</span>
                </span>
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <x-button wire:click="$set('showCreate', false)">إلغاء</x-button>
                <x-button type="submit" variant="primary">إنشاء المشروع</x-button>
            </div>
        </form>
    </x-modal>
</div>
