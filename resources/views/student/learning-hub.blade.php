@extends('layouts.app')

@section('title', 'Learning Hub | ZeroRiskInitiative')

@section('content')
<div class="student-dashboard learning-hub">
    @include('student.partials.navbar')

    <main id="main-content" tabindex="-1" class="learning-shell">
        @include('partials.messages')
        <header class="learning-heading">
            <span class="learning-eyebrow">LEARN BEFORE YOU PLAY</span>
            <h1>Learning <span>Hub</span></h1>
            <p>Know the risks before your next shift.</p>
        </header>

        <article class="learning-lesson" aria-labelledby="first-shift-heading">
            <header class="learning-lesson-heading">
                <ul class="learning-meta" aria-label="Level 1 mission">
                    <li class="learning-level">Level 1</li>
                    <li>10-minute mission</li>
                    <li>6 hazards</li>
                </ul>
                <h2 id="first-shift-heading">First Shift <span>(Fatal Four)</span></h2>
            </header>

            <div class="learning-layout">
                @include('student.partials.learning-gallery', [
                    'level' => 1,
                    'priority' => true,
                    'images' => [
                        ['file' => 'LevelOne1.webp', 'caption' => 'Site overview', 'alt' => 'Level 1 construction site with an excavator, building frame, and six inspection objectives.'],
                        ['file' => 'LevelOne2.webp', 'caption' => 'Electrical inspection', 'alt' => 'Player inspecting an exposed electrical box outside the site cabin in Level 1.'],
                        ['file' => 'LevelOne3.webp', 'caption' => 'Scaffold inspection', 'alt' => 'Player inspecting a scaffold for falling objects in Level 1.'],
                    ],
                ])

                <div class="learning-copy">
                    <p>Level 1 turns theory into practice. The Fatal Four &mdash; falls, struck-by incidents, electrocution, and caught-in/between hazards &mdash; cause most real site fatalities, and six of them are waiting across this site.</p>
                    <p>Ten minutes is enough time to be methodical, not fast.</p>
                    <blockquote>The core lesson: <strong>assume nothing is safe until you've verified it.</strong></blockquote>
                    <p>Barricades, signage, and spotters exist for a reason, and ignoring any one of them can end the shift early. You learn to inspect equipment before use, keep clear of suspended loads, and never take shortcuts around edge protection.</p>
                    <p class="learning-takeaway">Speed never outranks a life here.</p>
                </div>
            </div>
        </article>

        <article class="learning-lesson" aria-labelledby="live-wire-heading">
            <header class="learning-lesson-heading">
                <ul class="learning-meta" aria-label="Level 2 mission">
                    <li class="learning-level">Level 2</li>
                    <li>12-minute mission</li>
                    <li>6 electrical hazards</li>
                </ul>
                <h2 id="live-wire-heading">Live Wire <span>(Electrical)</span></h2>
            </header>

            <div class="learning-layout">
                @include('student.partials.learning-gallery', [
                    'level' => 2,
                    'priority' => false,
                    'images' => [
                        ['file' => 'LevelTwo1.webp', 'caption' => 'Electrical safety gear', 'alt' => 'Level 2 player at an electrical PPE station with insulated gloves and a voltage tester.'],
                        ['file' => 'LevelTwo2.webp', 'caption' => 'Faulty equipment inspection', 'alt' => 'Level 2 player inspecting a faulty angle grinder and its cable on a workbench.'],
                    ],
                ])

                <div class="learning-copy">
                    <p>Electricity doesn't give second chances. Level 2 teaches that every cable, panel, and piece of gear must be treated as live until proven otherwise.</p>
                    <blockquote><strong>Lockout/tagout isn't paperwork</strong> &mdash; it's the barrier between you and a fatal shock.</blockquote>
                    <p>You learn to spot exposed wiring, damaged insulation, and equipment used in wet conditions, plus why water and high voltage never mix.</p>
                    <p>Six electrical hazards hide across the site in about twelve minutes. Grounding, insulation checks, and verifying de-energization before touching anything become automatic.</p>
                    <p class="learning-takeaway">If you're unsure whether a circuit is dead, stop and ask &mdash; guessing here costs everything.</p>
                </div>
            </div>
        </article>
        <article class="learning-lesson" aria-labelledby="high-rise-heading">
            <header class="learning-lesson-heading">
                <ul class="learning-meta" aria-label="Level 3 mission">
                    <li class="learning-level">Level 3</li>
                    <li>12-minute mission</li>
                    <li>6 height hazards</li>
                </ul>
                <h2 id="high-rise-heading">High Rise <span>(Work at Height)</span></h2>
            </header>

            <div class="learning-layout">
                @include('student.partials.learning-gallery', [
                    'level' => 3,
                    'priority' => false,
                    'images' => [
                        ['file' => 'LevelThree1.webp', 'caption' => 'Harness station', 'alt' => 'Level 3 player beside a harness station and work-at-height warning signs at a high-rise construction site.'],
                        ['file' => 'LevelThree2.webp', 'caption' => 'Safety harness guide', 'alt' => 'Level 3 illustrated guide showing the steps for putting on a safety harness.'],
                        ['file' => 'LevelThree3.webp', 'caption' => 'Open edge inspection', 'alt' => 'Level 3 player inspecting a worker who is not clipped on beside an open loading-bay edge.'],
                    ],
                ])

                <div class="learning-copy">
                    <p>Gravity always wins. Level 3 moves the action to scaffolding, ledges, and elevated platforms where a single misstep means a serious fall.</p>
                    <blockquote>The lesson is simple: <strong>fall protection is non-negotiable.</strong></blockquote>
                    <p>You inspect harnesses and lanyards before clipping in, verify anchor points can actually hold weight, and never remove guardrails "just for a moment."</p>
                    <p>Dropped objects are just as dangerous as falling people, so tools get tethered and zones below stay clear. Six height hazards are scattered across twelve minutes of play.</p>
                    <p class="learning-takeaway">Working at height demands a plan for every move &mdash; including how you'd get down if something goes wrong.</p>
                </div>
            </div>
        </article>
        <article class="learning-lesson" aria-labelledby="deep-cut-heading">
            <header class="learning-lesson-heading">
                <ul class="learning-meta" aria-label="Level 4 mission">
                    <li class="learning-level">Level 4</li>
                    <li>12-minute mission</li>
                    <li>6 excavation hazards</li>
                </ul>
                <h2 id="deep-cut-heading">Deep Cut <span>(Excavations)</span></h2>
            </header>

            <div class="learning-layout">
                @include('student.partials.learning-gallery', [
                    'level' => 4,
                    'priority' => false,
                    'images' => [
                        ['file' => 'LevelFour1.webp', 'caption' => 'Excavation site', 'alt' => 'Level 4 player at a construction site with a barricaded service trench, excavator, and warning cones.'],
                        ['file' => 'LevelFour2.webp', 'caption' => 'Trench inspection', 'alt' => 'Level 4 player inspecting a barricaded trench while a four-gas monitor displays air readings.'],
                    ],
                ])

                <div class="learning-copy">
                    <p>The ground itself can turn against you. Level 4 teaches that trenches and excavations kill fast &mdash; cave-ins happen without warning, and buried utilities turn a routine dig into a catastrophe.</p>
                    <blockquote><strong>Sloping, shoring, and shielding aren't optional extras;</strong> they're what keep the walls from collapsing on you.</blockquote>
                    <p>Before a single shovel hits dirt, you locate and mark underground lines, check for standing water, and confirm a safe exit exists within twenty-five feet.</p>
                    <p>Six excavation hazards are buried across the site in twelve minutes.</p>
                    <p class="learning-takeaway">The deepest lesson: respect the earth. Shore it, slope it, or stay out of it.</p>
                </div>
            </div>
        </article>
    </main>
</div>
@endsection
