<?php

namespace App\Http\Controllers;

use App\Interfaces\BoardingHouseRepositoryInterface;
use App\Interfaces\CategoryRepositoryInterface;
use App\Interfaces\CityRepositoryInterface;
use Illuminate\Http\Request;
class BoardingHouseController extends Controller
{
    private CityRepositoryInterface $cityRepository;
    private CategoryRepositoryInterface $categoryRepository;
    private BoardingHouseRepositoryInterface $boardingHouseRepository;

    public function __construct(
        CityRepositoryInterface $cityRepository,
        CategoryRepositoryInterface $categoryRepository,
        BoardingHouseRepositoryInterface $boardingHouseRepository,
    ) {
        $this->cityRepository = $cityRepository;
        $this->categoryRepository = $categoryRepository;
        $this->boardingHouseRepository = $boardingHouseRepository;
    }
    public function find()
    {
        $categories = $this->categoryRepository->getAllCategories();
        $cities = $this->cityRepository->getAllCities();
        $boardingHouses = $this->boardingHouseRepository->getAllBoardingHouses();

        return view('pages.boarding-house.find', compact('categories', 'cities', 'boardingHouses'));
    }

    public function findResult(Request $request)
    {
        $categories = $this->categoryRepository->getAllCategories();
        $cities = $this->cityRepository->getAllCities();
        $boardingHouses = $this->boardingHouseRepository->getAllBoardingHouses($request->search, $request->category, $request->city);

        return view('pages.boarding-house.find-result', compact('categories', 'cities', 'boardingHouses'));
    }

    public function show($slug)
    {
        $boardingHouse = $this->boardingHouseRepository->getBoardingHousesBySlug($slug);

        if (!$boardingHouse) {
            abort(404);
        }

        return view('pages.boarding-house.show', compact('boardingHouse'));
    }

    public function rooms($slug)
    {
        $boardingHouse = $this->boardingHouseRepository->getBoardingHousesBySlug($slug);

        if (!$boardingHouse) {
            abort(404);
        }

        return view('pages.boarding-house.rooms', compact('boardingHouse'));
    }

    public function booking(Request $request, $slug)
    {
        $boardingHouse = $this->boardingHouseRepository->getBoardingHousesBySlug($slug);

        if (!$boardingHouse) {
            abort(404);
        }

        $room = $boardingHouse->rooms()->findOrFail($request->room_id);

        return view('pages.booking.information', compact('boardingHouse', 'room'));
    }

}
