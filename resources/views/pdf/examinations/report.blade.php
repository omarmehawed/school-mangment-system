@extends('pdf.layout')

@section('content')
    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headers) }}">
                        {{ $locale === 'ar' ? 'لا توجد بيانات' : 'No records found.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
