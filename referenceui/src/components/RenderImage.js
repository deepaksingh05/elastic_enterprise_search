import React from "react";

export default class RenderImage extends React.Component {

  render() {
    let image = "";
    const result = this.props.result;

    if (result.hasOwnProperty('field_article_thumbnail')) {
      if (result.field_article_thumbnail.raw !== '') {
        image = result.field_article_thumbnail.raw;
      }
    }

    if (result.hasOwnProperty('field_event_image')) {
      if (result.field_event_image.raw !== '') {
        image = result.field_event_image.raw;
      }
    }

    if (result.hasOwnProperty('field_story_thumbnail')) {
      if (result.field_story_thumbnail.raw !== '') {
        image = result.field_story_thumbnail.raw;
      }
    }

    if (image) {
      return (
        <span className="blog-img float-lg-right ml-lg-3"><img height="220px" width="220px" alt={image} src={image} /></span>
      )
    }

    return (null)

  }
}