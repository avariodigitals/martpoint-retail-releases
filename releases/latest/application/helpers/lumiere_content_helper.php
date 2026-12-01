<?php defined('BASEPATH') OR exit('No direct script access allowed');

function mp_lumiere_fields(){
	$groups = [
		'Our Story' => [
			'story_eyebrow' => ['The story eyebrow', 'THE LUMIÈRE EXPERIENCE'],
			'story_title' => ['The story heading', 'Skincare that feels like self-care.'],
			'story_text' => ['The story', 'Every beautiful routine begins with a little intention. Discover curated essentials and thoughtful rituals that make caring for your skin the best part of your day.'],
			'story_button' => ['Story button label', 'Discover Your Ritual'],
			'story_image' => ['Story image', '', 'image'],
		],
		'Homepage story' => [
			'home_story_eyebrow' => ['Homepage story eyebrow', 'A MOMENT TO FEEL GOOD'],
			'home_story_title' => ['Homepage story heading', 'Skincare that feels like self-care.'],
			'home_story_text' => ['Homepage story text', 'Every beautiful routine begins with a little intention. Discover curated essentials and thoughtful rituals that make caring for your skin the best part of your day.'],
			'home_story_button' => ['Homepage story button label', 'Discover Your Ritual'],
			'home_story_image' => ['Homepage story image', '', 'image'],
		],
	];
	$fields=[];
	foreach($groups as $group=>$entries) foreach($entries as $key=>$entry){
		$fields[$key]=['group'=>$group,'label'=>$entry[0],'default'=>$entry[1],'type'=>$entry[2]??(mb_strlen($entry[1])>85?'textarea':'text')];
	}
	return $fields;
}

function mp_lumiere_values($json){
	$data=json_decode((string)$json,true);$saved=is_array($data['lumiere']??null)?$data['lumiere']:[];$values=[];
	foreach(mp_lumiere_fields() as $key=>$field)$values[$key]=isset($saved[$key])&&is_string($saved[$key])&&trim($saved[$key])!==''?$saved[$key]:$field['default'];
	return $values;
}
