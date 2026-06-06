<?php
/*
Plugin Name: OTN Homepage Sections
Description: Homepage sections for Tamil Novel Website using Organize Series.
Version: 2.0
Author: Thangaraj
*/
if (!defined('ABSPATH')) exit;

function otn_latest_chapters() {
    ob_start();
    $query = new WP_Query(array('post_type'=>'post','posts_per_page'=>10));
    echo '<ul>';
    while($query->have_posts()){ $query->the_post();
        echo '<li><a href="'.get_permalink().'">'.get_the_title().'</a> <small>(' . get_the_date() . ')</small></li>';
    }
    echo '</ul>';
    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode('latest_chapters','otn_latest_chapters');

function otn_novel_cards($completed=false){
    ob_start();
    $series = get_terms(array('taxonomy'=>'series','hide_empty'=>true));
    echo '<div class="otn-grid">';
    foreach($series as $novel){
        $is_completed = stripos($novel->description,'[completed]') !== false;
        if($completed != $is_completed) continue;

        $posts = get_posts(array(
            'post_type'=>'post',
            'posts_per_page'=>-1,
            'tax_query'=>array(array(
                'taxonomy'=>'series',
                'field'=>'term_id',
                'terms'=>$novel->term_id
            ))
        ));
        if(empty($posts)) continue;

        $total_chapters = count($posts);
        $latest_post = $posts[0];
        $cover = has_post_thumbnail($latest_post->ID) ? get_the_post_thumbnail($latest_post->ID,'medium') : '';

        echo '<div class="otn-card">';
        echo $cover;
        echo '<h3>'.esc_html($novel->name).'</h3>';
        echo '<p>Total Chapters: '.$total_chapters.'</p>';
        echo '<p>Latest: '.esc_html($latest_post->post_title).'</p>';
        echo '<p>Status: '.($completed?'Completed':'Ongoing').'</p>';
        echo '<p>Updated: '.human_time_diff(strtotime($latest_post->post_date), current_time('timestamp')).' ago</p>';
        echo '<a class="otn-btn" href="'.get_term_link($novel).'">Read Novel</a>';
        echo '</div>';
    }
    echo '</div>';
    return ob_get_clean();
}

function otn_ongoing_cards(){ return otn_novel_cards(false); }
add_shortcode('ongoing_novels','otn_ongoing_cards');

function otn_completed_cards(){ return otn_novel_cards(true); }
add_shortcode('completed_novels','otn_completed_cards');

function otn_recently_updated_novels(){
    ob_start();
    $series_updates=array();
    $posts=get_posts(array('post_type'=>'post','posts_per_page'=>200,'orderby'=>'date','order'=>'DESC'));
    foreach($posts as $post){
        $terms=wp_get_post_terms($post->ID,'series');
        if(!empty($terms)){
            $series=$terms[0];
            if(!isset($series_updates[$series->term_id])){
                $series_updates[$series->term_id]=array(
                    'name'=>$series->name,
                    'link'=>get_term_link($series),
                    'date'=>strtotime($post->post_date)
                );
            }
        }
    }
    uasort($series_updates,function($a,$b){ return $b['date']-$a['date'];});
    echo '<ul>';
    $count=0;
    foreach($series_updates as $novel){
        echo '<li><a href="'.$novel['link'].'">'.$novel['name'].'</a></li>';
        if(++$count>=10) break;
    }
    echo '</ul>';
    return ob_get_clean();
}
add_shortcode('recently_updated','otn_recently_updated_novels');

function otn_styles(){
wp_register_style('otn-inline', false);
wp_enqueue_style('otn-inline');
wp_add_inline_style('otn-inline', '
.otn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px}
.otn-card{background:#fff;padding:15px;border:1px solid #ddd;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.08)}
.otn-card img{width:100%;height:320px;object-fit:cover;border-radius:6px}
.otn-card h3{margin-top:10px;font-size:20px}
.otn-btn{display:inline-block;padding:8px 15px;margin-top:10px;text-decoration:none;border-radius:5px}
');
}
add_action('wp_enqueue_scripts','otn_styles');
