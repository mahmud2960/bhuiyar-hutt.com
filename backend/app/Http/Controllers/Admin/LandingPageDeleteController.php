<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class LandingPageDeleteController extends Controller
{
    public function __invoke(
        LandingPage $landingPage
    ): RedirectResponse {
        try {
            DB::transaction(function () use ($landingPage) {
                $landingPage->delete();
            });

            return redirect()
                ->route('admin.landing-pages.index')
                ->with(
                    'success',
                    'Landing page deleted successfully. Products and existing orders were not deleted.'
                );

        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.landing-pages.index')
                ->with(
                    'error',
                    'Landing page could not be deleted. Please try again.'
                );
        }
    }
}
